/*
  SmartHome MQTT integration reference for ONE ESP32.
  This is an integration example, NOT a complete merged hardware firmware.

  Libraries:
    - WiFi (ESP32 core)
    - PubSubClient
    - ArduinoJson

  Implement applyDoor(), applyPump(), setWateringMode(), and reinitSensor()
  using the final GPIO map and MCP23017 mapping before uploading to real hardware.
*/
#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>

const char* WIFI_SSID = "GANTI_WIFI";
const char* WIFI_PASSWORD = "GANTI_PASSWORD";
const char* MQTT_HOST = "192.168.1.45"; // Ganti dengan IP LAN PC/broker Mosquitto Anda
const uint16_t MQTT_PORT = 1883;
const char* MQTT_USER = "";
const char* MQTT_PASSWORD = "";

const char* TOPIC_TELEMETRY = "smarthome/home/telemetry";
const char* TOPIC_STATUS = "smarthome/home/status";
const char* TOPIC_COMMAND = "smarthome/home/cmd";
const char* TOPIC_ACK = "smarthome/home/ack";
const char* TOPIC_LOG = "smarthome/home/log";

WiFiClient wifiClient;
PubSubClient mqtt(wifiClient);
unsigned long lastTelemetryAt = 0;

bool wateringLockout = false;
bool doorLockout = false;
bool pumpOn = false;
bool doorOpen = false;
String wateringMode = "AUTO";
bool pendingRestart = false;
unsigned long restartScheduledAt = 0;

void publishTelemetry();
void publishLog(const char* level, const char* module, const char* code, const char* message);

// Replace the bodies with the final hardware code.
bool applyDoor(const char* action) {
  if (strcmp(action, "open") == 0) {
    if (doorLockout) return false;
    doorOpen = true;
    /* servo: unlock/open safely */
    return true;
  }
  if (strcmp(action, "close") == 0) {
    doorOpen = false;
    /* servo: close/lock safely */
    return true;
  }
  return false;
}

bool applyPump(const char* action) {
  if (strcmp(action, "off") == 0) {
    pumpOn = false;
    /* relay OFF always allowed */
    return true;
  }
  if (strcmp(action, "on") == 0) {
    // IMPORTANT: enforce sensor-validity, safety-lock and max-runtime here.
    // Never trust the web app as the only safety layer.
    const bool soilValid = true; // Replace with actual validation.
    if (!soilValid || wateringLockout) return false;
    pumpOn = true;
    /* relay ON */
    return true;
  }
  return false;
}

bool setWateringMode(const char* action) {
  if (strcmp(action, "auto") == 0) { wateringMode = "AUTO"; return true; }
  if (strcmp(action, "manual") == 0) { wateringMode = "MANUAL"; return true; }
  return false;
}

bool reinitSensor(const char* target) {
  // Re-initialize sensor/module requested from the web Debug Center.
  if (strcmp(target, "dht") == 0) { /* dht.begin(); */ return true; }
  if (strcmp(target, "soil") == 0) { /* analogRead(SOIL_PIN); */ return true; }
  if (strcmp(target, "ultrasonic") == 0) { /* reset TRIG/ECHO pins */ return true; }
  if (strcmp(target, "servo") == 0) { /* doorServo.detach(); doorServo.attach(SERVO_PIN); */ return true; }
  if (strcmp(target, "all") == 0 || strlen(target) == 0) {
    /* re-init DHT, soil, ultrasonic, servo */
    return true;
  }
  return false;
}

bool applySystemRecovery(const char* action, const char* target, String& ackMsg) {
  if (strcmp(action, "ping_status") == 0) {
    publishTelemetry();
    ackMsg = "Status and telemetry synced";
    return true;
  }
  if (strcmp(action, "safe_mode") == 0) {
    applyPump("off");
    applyDoor("close");
    wateringMode = "MANUAL";
    publishTelemetry();
    publishLog("info", "recovery", "SAFE_MODE_APPLIED", "All actuators set to safe OFF state from web Debug Center");
    ackMsg = "Safe mode applied (pump OFF, door closed, MANUAL)";
    return true;
  }
  if (strcmp(action, "reset_pump_lock") == 0) {
    applyPump("off");
    wateringLockout = false;
    publishTelemetry();
    publishLog("info", "recovery", "PUMP_LOCK_RESET", "Pump safety lockout cleared from web Debug Center");
    ackMsg = "Pump safety lockout cleared";
    return true;
  }
  if (strcmp(action, "reset_door_lockout") == 0) {
    doorLockout = false;
    applyDoor("close");
    publishTelemetry();
    publishLog("info", "recovery", "DOOR_LOCKOUT_RESET", "Door PIN lockout cleared from web Debug Center");
    ackMsg = "Door lockout cleared";
    return true;
  }
  if (strcmp(action, "reinit_sensor") == 0) {
    bool ok = reinitSensor(target);
    if (ok) {
      publishTelemetry();
      publishLog("info", "recovery", "SENSOR_REINIT_OK", "Sensor/module re-initialized from web Debug Center");
      ackMsg = String("Re-init completed: ") + (strlen(target) ? target : "all");
    } else {
      ackMsg = "Unknown sensor target";
    }
    return ok;
  }
  if (strcmp(action, "restart") == 0) {
    applyPump("off");
    pendingRestart = true;
    restartScheduledAt = millis() + 800UL;
    publishLog("warning", "system", "ESP32_RESTARTING", "Remote restart triggered from web Debug Center");
    ackMsg = "ESP32 will restart shortly";
    return true;
  }
  ackMsg = "Unknown system recovery action";
  return false;
}

void publishLog(const char* level, const char* module, const char* code, const char* message) {
  StaticJsonDocument<384> doc;
  doc["device_id"] = "esp32-main";
  doc["level"] = level;
  doc["module"] = module;
  doc["code"] = code;
  doc["message"] = message;
  doc["timestamp_ms"] = millis();
  char payload[384];
  size_t n = serializeJson(doc, payload, sizeof(payload));
  mqtt.publish(TOPIC_LOG, payload, n);
}

void publishAck(const char* requestId, bool accepted, const char* message) {
  StaticJsonDocument<256> doc;
  doc["device_id"] = "esp32-main";
  doc["request_id"] = requestId;
  doc["accepted"] = accepted;
  doc["message"] = message;
  char payload[256];
  size_t n = serializeJson(doc, payload, sizeof(payload));
  mqtt.publish(TOPIC_ACK, payload, n);
}

void onMqttMessage(char* topic, byte* payload, unsigned int length) {
  if (strcmp(topic, TOPIC_COMMAND) != 0) return;
  StaticJsonDocument<512> doc;
  DeserializationError err = deserializeJson(doc, payload, length);
  if (err) {
    publishLog("error", "mqtt", "COMMAND_JSON_INVALID", "Command payload is not valid JSON");
    return;
  }
  const char* device = doc["device"] | "";
  const char* action = doc["action"] | "";
  const char* target = doc["target"] | "";
  const char* requestId = doc["request_id"] | "";
  bool accepted = false;
  String ackMsg = "Command applied";

  if (strcmp(device, "door") == 0) accepted = applyDoor(action);
  else if (strcmp(device, "pump") == 0) accepted = applyPump(action);
  else if (strcmp(device, "watering_mode") == 0) accepted = setWateringMode(action);
  else if (strcmp(device, "system") == 0) accepted = applySystemRecovery(action, target, ackMsg);
  else if (strcmp(device, "automation") == 0) {
    // Parse doc["rule"], doc["enabled"] and doc["config"] then update rule settings.
    accepted = true;
  }

  if (!accepted && ackMsg == "Command applied") ackMsg = "Command rejected by firmware";
  publishAck(requestId, accepted, ackMsg.c_str());
  if (!accepted) publishLog("warning", "command", "COMMAND_REJECTED", ackMsg.c_str());
}

void connectWifi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) delay(300);
}

void connectMqtt() {
  while (!mqtt.connected()) {
    String clientId = "esp32-smarthome-" + String((uint32_t)ESP.getEfuseMac(), HEX);
    bool connected = (strlen(MQTT_USER) > 0)
      ? mqtt.connect(clientId.c_str(), MQTT_USER, MQTT_PASSWORD)
      : mqtt.connect(clientId.c_str());
    if (connected) {
      mqtt.subscribe(TOPIC_COMMAND, 1);
      mqtt.publish(TOPIC_STATUS, "{\"device_id\":\"esp32-main\",\"online\":true}", true);
    } else {
      delay(2000);
    }
  }
}

void publishTelemetry() {
  StaticJsonDocument<768> doc;
  doc["device_id"] = "esp32-main";
  doc["timestamp_ms"] = millis();
  // Replace placeholders with actual values after integrating all indoor/outdoor sensors.
  doc["temperature_c"] = nullptr;
  doc["air_humidity_percent"] = nullptr;
  doc["soil_raw"] = 0;
  doc["soil_percent"] = nullptr;
  doc["light_raw"] = 0;
  doc["light_percent"] = nullptr;
  doc["distance_cm"] = nullptr;
  doc["door_open"] = doorOpen;
  doc["motion_detected"] = false;
  doc["pump_on"] = pumpOn;
  doc["watering_mode"] = wateringMode;
  doc["watering_lockout"] = wateringLockout;
  doc["door_lockout"] = doorLockout;
  doc["wifi_rssi"] = WiFi.RSSI();
  char payload[768];
  size_t n = serializeJson(doc, payload, sizeof(payload));
  mqtt.publish(TOPIC_TELEMETRY, payload, n);
}

void setup() {
  Serial.begin(115200);
  // Initialize sensors, LCD, servo, keypad, LEDs, relay and MCP23017 here.
  // Set relay/pump OFF before starting Wi-Fi or MQTT.
  connectWifi();
  mqtt.setServer(MQTT_HOST, MQTT_PORT);
  mqtt.setCallback(onMqttMessage);
  connectMqtt();
}

void loop() {
  if (pendingRestart && millis() >= restartScheduledAt) {
    mqtt.disconnect();
    delay(100);
    ESP.restart();
  }
  if (WiFi.status() != WL_CONNECTED) connectWifi();
  if (!mqtt.connected()) connectMqtt();
  mqtt.loop();
  if (millis() - lastTelemetryAt >= 5000UL) {
    lastTelemetryAt = millis();
    publishTelemetry();
  }
  // Continue scanning keypad, HC-SR04, sensors and safety interlocks without long delays.
}
