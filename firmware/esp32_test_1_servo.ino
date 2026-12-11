/*
  ============================================================
  SmartHome ESP32 — Program Tes 1 Servo 3 Kaki (Pintu Utama)
  ============================================================
  Library yang dibutuhkan di Arduino IDE:
    - Board   : ESP32 Dev Module (esp32 by Espressif Systems)
    - Library : ArduinoJson (by Benoit Blanchon, v7+)
    - Library : ESP32Servo (by Kevin Harrington / John K. Bennett)

  Wiring 3 Kabel Servo (SG90 / MG90S):
    - Cokelat / Hitam  ---> GND ESP32
    - Merah (tengah)   ---> VIN / 5V ESP32 (jangan ke 3V3!)
    - Oranye / Kuning  ---> GPIO 13 (pin PWM aman, bukan strapping pin)

  Catatan Daya:
    - 1 servo kecil SG90/MG90S tanpa beban berat masih bisa dites pakai VIN (5V) USB.
    - Jika ESP32 ikut restart saat servo bergerak (atau memakai servo besar MG995/MG996R),
      gunakan adaptor 5V eksternal untuk servo dan satukan GND adaptor dengan GND ESP32.

  Cara Tes:
    1. Install library "ESP32Servo" di Library Manager Arduino IDE.
    2. Isi WIFI_SSID dan WIFI_PASSWORD (Wi-Fi 2.4 GHz).
    3. Upload ke ESP32, buka Serial Monitor (115200 baud).
    4. Buka https://smarthome-fawn.vercel.app (atau APK Android) -> menu Kontrol.
    5. Klik "Pintu utama" -> Buka (90 derajat) / Kunci (0 derajat).
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>
#include <ESP32Servo.h>

// ==================== UBAH SESUAI WIFI ANDA ====================
const char* WIFI_SSID       = "GANTI_NAMA_WIFI_2_4GHZ";
const char* WIFI_PASSWORD   = "GANTI_PASSWORD_WIFI";

// ==================== SERVER VERCEL PRODUKSI ====================
const char* SERVER_BASE_URL = "https://smarthome-fawn.vercel.app";
const char* DEVICE_ID       = "esp32-main";
const char* DEVICE_TOKEN    = "sh_prod_84b7a1f39c0e2d6574b8c9a1234f5e6d7890ab12cd34ef56";

// ==================== PIN & SUDUT SERVO ====================
const int PIN_SERVO        = 13;  // Pin sinyal PWM aman (oranye/kuning)
const int ANGLE_CLOSED     = 0;   // Sudut saat pintu terkunci (0-180)
const int ANGLE_OPEN       = 90;  // Sudut saat pintu terbuka (ubah misal 120 jika perlu)

Servo doorServo;
bool doorOpen = false;
bool heartbeatNeeded = false;
unsigned long lastPollMs = 0;
unsigned long lastHeartbeatMs = 0;
unsigned long lastWifiTryMs = 0;
unsigned long wifiBackoffMs = 2000UL;
bool wasWifiConnected = false;

void handleCommand(JsonObject cmd);

void applyServo(bool open) {
  doorOpen = open;
  int angle = open ? ANGLE_OPEN : ANGLE_CLOSED;
  doorServo.write(angle);
  Serial.printf("[SERVO] GPIO %d -> %s (%d derajat)\n",
                PIN_SERVO, open ? "BUKA" : "KUNCI", angle);
}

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
  doc["device_id"]            = DEVICE_ID;
  doc["temperature_c"]        = 28.0;
  doc["air_humidity_percent"] = 65.0;
  doc["soil_raw"]             = 1850;
  doc["soil_percent"]         = 46.0;
  doc["light_raw"]            = 760;
  doc["light_percent"]        = 60.0;
  doc["door_open"]            = doorOpen;
  doc["pump_on"]              = false;
  doc["led_on"]               = doorOpen;
  doc["watering_mode"]        = "MANUAL";
  doc["wifi_rssi"]            = WiFi.RSSI();

  String body;
  serializeJson(doc, body);
  int code = http.POST(body);
  String resp = (code >= 200 && code < 300) ? http.getString() : "";
  Serial.printf("[ONLINE] Heartbeat -> HTTP %d | PINTU=%s | RSSI=%d dBm\n",
                code, doorOpen ? "TERBUKA" : "TERKUNCI", WiFi.RSSI());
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

  // Kontrol utama: tombol Pintu utama (Buka / Kunci) di menu Kontrol
  if (strcmp(device, "door") == 0) {
    if (strcmp(action, "open") == 0) {
      applyServo(true);
      sendAck(reqId, true, "Servo pintu dibuka (90 derajat)");
      heartbeatNeeded = true;
      return;
    }
    if (strcmp(action, "close") == 0) {
      applyServo(false);
      sendAck(reqId, true, "Servo pintu dikunci (0 derajat)");
      heartbeatNeeded = true;
      return;
    }
  }

  // Juga terima tombol Safe Mode & Ping Status dari menu Debug
  if (strcmp(device, "system") == 0 && strcmp(action, "safe_mode") == 0) {
    applyServo(false);
    sendAck(reqId, true, "Safe mode: servo pintu dikunci");
    heartbeatNeeded = true;
    return;
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "ping_status") == 0) {
    sendAck(reqId, true, "ESP32 online (mode tes servo pintu)");
    heartbeatNeeded = true;
    return;
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "restart") == 0) {
    applyServo(false);
    sendAck(reqId, true, "ESP32 restart...");
    delay(300);
    ESP.restart();
    return;
  }

  sendAck(reqId, false, "Mode tes ini hanya mendukung kontrol Pintu (Servo)");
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

  // Inisialisasi PWM 50Hz standar servo (500-2400 us untuk SG90/MG90S)
  ESP32PWM::allocateTimer(0);
  doorServo.setPeriodHertz(50);
  doorServo.attach(PIN_SERVO, 500, 2400);
  applyServo(false);

  Serial.printf("\n[BOOT] SmartHome Test 1 Servo Pintu | GPIO=%d\n", PIN_SERVO);

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  maintainWifiNonBlocking();
}

void loop() {
  maintainWifiNonBlocking();
  if (WiFi.status() != WL_CONNECTED) return;

  unsigned long now = millis();

  if (now - lastPollMs >= 2000UL) {
    lastPollMs = now;
    pollCommands();
  }

  if (heartbeatNeeded || (now - lastHeartbeatMs >= 5000UL)) {
    heartbeatNeeded = false;
    lastHeartbeatMs = now;
    sendHeartbeat();
  }
}
