/*
  ============================================================
  SmartHome ESP32 — Program Tes Sederhana 1 Lampu (LED)
  ============================================================
  Library yang dibutuhkan di Arduino IDE:
    - Board   : ESP32 Dev Module (esp32 by Espressif Systems)
    - Library : ArduinoJson (by Benoit Blanchon, v7+)

  Pin:
    - GPIO 2  : LED bawaan ESP32 (atau hubungkan LED eksternal + resistor 220 ohm ke GPIO 2 dan GND)

  Cara Tes:
    1. Isi WIFI_SSID dan WIFI_PASSWORD (Wi-Fi 2.4 GHz).
    2. Upload ke ESP32, lalu buka Serial Monitor (115200 baud).
    3. Buka https://smarthome-fawn.vercel.app -> Login -> menu Kontrol.
    4. Klik "Lampu LED Indikator" -> Nyalakan / Matikan.
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>

// ==================== UBAH SESUAI WIFI ANDA ====================
const char* WIFI_SSID       = "GANTI_NAMA_WIFI_2_4GHZ";
const char* WIFI_PASSWORD   = "GANTI_PASSWORD_WIFI";

// ==================== SERVER VERCEL PRODUKSI ====================
const char* SERVER_BASE_URL = "https://smarthome-fawn.vercel.app";
const char* DEVICE_ID       = "esp32-main";
const char* DEVICE_TOKEN    = "sh_prod_84b7a1f39c0e2d6574b8c9a1234f5e6d7890ab12cd34ef56";

// ==================== PIN 1 LAMPU LED ====================
const int PIN_LED = 2; // LED built-in ESP32 (ubah jika pakai pin lain, misal 23)

bool ledState = false;
bool heartbeatNeeded = false;
unsigned long lastPollMs = 0;
unsigned long lastHeartbeatMs = 0;
unsigned long lastWifiTryMs = 0;
unsigned long wifiBackoffMs = 2000UL;
bool wasWifiConnected = false;

void handleCommand(JsonObject cmd);

bool startHttp(HTTPClient& http, WiFiClientSecure& client, const String& path) {
  client.setInsecure();
  if (!http.begin(client, String(SERVER_BASE_URL) + path)) return false;
  http.setTimeout(6000);
  http.addHeader("X-Device-Token", DEVICE_TOKEN);
  http.addHeader("Accept", "application/json");
  http.addHeader("Content-Type", "application/json");
  return true;
}

void sendAck(const char* requestId, bool accepted, const char* message) {
  if (!requestId || strlen(requestId) == 0) return;
  WiFiClientSecure client;
  HTTPClient http;
  if (!startHttp(http, client, "/api/v1/device/ack")) return;

  JsonDocument doc;
  doc["device_id"]  = DEVICE_ID;
  doc["request_id"] = requestId;
  doc["accepted"]   = accepted;
  doc["message"]    = message;

  String body;
  serializeJson(doc, body);
  int code = http.POST(body);
  Serial.printf("[ACK] %s -> HTTP %d (%s)\n", requestId, code, message);
  http.end();
}

void sendHeartbeat() {
  WiFiClientSecure client;
  HTTPClient http;
  if (!startHttp(http, client, "/api/v1/device/telemetry")) return;

  JsonDocument doc;
  doc["device_id"]     = DEVICE_ID;
  doc["temperature_c"] = 28.0;
  doc["air_humidity_percent"] = 65.0;
  doc["soil_raw"]      = 1850;
  doc["soil_percent"]  = 46.0;
  doc["light_raw"]     = 760;
  doc["light_percent"] = 60.0;
  doc["door_open"]     = false;
  doc["pump_on"]       = false;
  doc["led_on"]        = ledState;
  doc["watering_mode"] = "AUTO";
  doc["wifi_rssi"]     = WiFi.RSSI();

  String body;
  serializeJson(doc, body);
  int code = http.POST(body);
  String resp = (code >= 200 && code < 300) ? http.getString() : "";
  Serial.printf("[ONLINE] Heartbeat -> HTTP %d | LED=%s | RSSI=%d dBm\n",
                code, ledState ? "ON" : "OFF", WiFi.RSSI());
  http.end();

  if (resp.length() > 0) {
    JsonDocument respDoc;
    if (deserializeJson(respDoc, resp) == DeserializationError::Ok) {
      JsonArray pending = respDoc["pending_commands"].as<JsonArray>();
      for (JsonObject cmd : pending) {
        handleCommand(cmd);
      }
    }
  }
}

void handleCommand(JsonObject cmd) {
  const char* reqId  = cmd["request_id"] | "";
  const char* device = cmd["device"]     | "";
  const char* action = cmd["action"]     | "";

  Serial.printf("[CMD] device=%s action=%s\n", device, action);

  if (strcmp(device, "led") == 0 || strcmp(device, "lamp") == 0) {
    int pin = cmd["pin"].is<int>() ? cmd["pin"].as<int>() : PIN_LED;
    if (pin == PIN_LED || strcmp(action, "all_on") == 0 || strcmp(action, "all_off") == 0) {
      if (strcmp(action, "on") == 0 || strcmp(action, "all_on") == 0) {
        ledState = true;
        digitalWrite(PIN_LED, HIGH);
        sendAck(reqId, true, "Lampu LED dinyalakan");
        heartbeatNeeded = true;
        return;
      }
      if (strcmp(action, "off") == 0 || strcmp(action, "all_off") == 0) {
        ledState = false;
        digitalWrite(PIN_LED, LOW);
        sendAck(reqId, true, "Lampu LED dimatikan");
        heartbeatNeeded = true;
        return;
      }
      if (strcmp(action, "toggle") == 0) {
        ledState = !ledState;
        digitalWrite(PIN_LED, ledState ? HIGH : LOW);
        sendAck(reqId, true, ledState ? "Lampu LED dinyalakan" : "Lampu LED dimatikan");
        heartbeatNeeded = true;
        return;
      }
    }
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "safe_mode") == 0) {
    ledState = false;
    digitalWrite(PIN_LED, LOW);
    sendAck(reqId, true, "Safe mode: lampu LED dimatikan");
    heartbeatNeeded = true;
    return;
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "ping_status") == 0) {
    sendAck(reqId, true, "ESP32 online (mode tes 1 lampu)");
    heartbeatNeeded = true;
    return;
  }

  sendAck(reqId, false, "Mode tes hanya mendukung kontrol Lampu LED");
}

void pollCommands() {
  WiFiClientSecure client;
  HTTPClient http;
  if (!startHttp(http, client, String("/api/v1/device/commands?device_id=") + DEVICE_ID)) return;

  int code = http.GET();
  String resp = (code == 200) ? http.getString() : "";
  http.end();

  if (resp.length() > 0) {
    JsonDocument doc;
    if (deserializeJson(doc, resp) == DeserializationError::Ok) {
      JsonArray commands = doc["commands"].as<JsonArray>();
      for (JsonObject cmd : commands) {
        handleCommand(cmd);
      }
    }
  }
}

void maintainWifiNonBlocking() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wasWifiConnected) {
      wasWifiConnected = true;
      wifiBackoffMs = 2000UL;
      Serial.printf("[WIFI] Terhubung! IP: %s | RSSI: %d dBm\n",
                    WiFi.localIP().toString().c_str(), WiFi.RSSI());
      sendHeartbeat();
    }
    return;
  }

  wasWifiConnected = false;
  unsigned long now = millis();
  if (lastWifiTryMs == 0 || (now - lastWifiTryMs >= wifiBackoffMs)) {
    lastWifiTryMs = now;
    Serial.printf("[WIFI] Menghubungkan ke %s (retry %lus)...\n",
                  WIFI_SSID, wifiBackoffMs / 1000UL);
    WiFi.disconnect(false);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    wifiBackoffMs = min(wifiBackoffMs * 2UL, 30000UL);
  }
}

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.printf("\n[BOOT] SmartHome Test 1 Lampu | Reset reason=%d\n", (int)esp_reset_reason());
  pinMode(PIN_LED, OUTPUT);
  digitalWrite(PIN_LED, LOW);

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  maintainWifiNonBlocking();
}

void loop() {
  maintainWifiNonBlocking();
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  unsigned long now = millis();

  // Cek perintah Nyalakan/Matikan lampu setiap 2 detik
  if (now - lastPollMs >= 2000UL) {
    lastPollMs = now;
    pollCommands();
  }

  // Kirim status Online ke Dashboard segera setelah ada perubahan, atau tiap 5 detik
  if (heartbeatNeeded || (now - lastHeartbeatMs >= 5000UL)) {
    heartbeatNeeded = false;
    lastHeartbeatMs = now;
    sendHeartbeat();
  }
}
