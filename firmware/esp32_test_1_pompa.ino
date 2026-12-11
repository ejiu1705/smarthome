/*
  ============================================================
  SmartHome ESP32 — Program Tes 1 Dinamo Pompa Air (Relay / MOSFET)
  ============================================================
  Library yang dibutuhkan di Arduino IDE:
    - Board   : ESP32 Dev Module (esp32 by Espressif Systems)
    - Library : ArduinoJson (by Benoit Blanchon, v7+)

  PENTING — RANGKAIAN HARDWARE (WAJIB DIPERHATIKAN):
    1. JANGAN sambungkan dinamo pompa air langsung ke pin GPIO ESP32!
       GPIO ESP32 hanya 3.3V / ~12-20mA — dinamo bisa merusak ESP32
       atau menyebabkan brownout/reset terus-menerus.
    2. Gunakan Modul Relay 1-Channel (atau MOSFET/L298N + dioda flyback 1N4007)
       dengan sumber daya eksternal (adaptor/baterai 5V-12V) untuk dinamo.
    3. Gunakan GPIO 26 (AMAN — bukan strapping pin seperti GPIO 0, 2, 12, 15).
    4. Cabut kabel ke relay/dinamo saat proses Upload jika upload gagal,
       dan tahan tombol BOOT di ESP32 saat muncul "Connecting......".

  Wiring Singkat (Modul Relay 1-Channel):
    - ESP32 GPIO 26  ---> IN Relay
    - ESP32 GND      ---> GND Relay
    - 5V (VIN/Ext)   ---> VCC Relay
    - Power Eksternal (+) ---> COM Relay
    - NO Relay            ---> Dinamo Pompa (+)
    - Dinamo Pompa (-)    ---> Power Eksternal (-)

  Cara Tes:
    1. Isi WIFI_SSID dan WIFI_PASSWORD (Wi-Fi 2.4 GHz).
    2. Atur PUMP_ACTIVE_LOW (true = relay modul biru umumnya, false = Active-HIGH / MOSFET).
    3. Pilih Board: "ESP32 Dev Module", Upload Speed: 115200.
    4. Upload ke ESP32, lalu buka Serial Monitor (115200 baud).
    5. Buka https://smarthome-fawn.vercel.app (atau APK Android) -> Login -> menu Kontrol.
    6. Klik "Pompa penyiraman" -> Nyalakan / Matikan.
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

// ==================== PIN & KONFIGURASI POMPA AIR ====================
// GPIO 26 adalah pin aman (bukan strapping pin, tidak mengganggu proses upload/boot).
const int  PIN_PUMP        = 26;

// Kebanyakan modul relay biru 5V bersifat Active-LOW (LOW = NYALA, HIGH = MATI).
// Ubah ke `false` jika memakai relay Active-HIGH, driver L298N, atau MOSFET/transistor NPN.
const bool PUMP_ACTIVE_LOW = true;

// Batas aman maksimal pompa menyala terus-menerus (60 detik) untuk mencegah dinamo panas/kering.
// Ubah ke 0 jika ingin menonaktifkan batas waktu otomatis.
const unsigned long MAX_PUMP_RUNTIME_MS = 60000UL;

bool pumpState = false;
bool heartbeatNeeded = false;
unsigned long pumpStartedMs = 0;
unsigned long lastPollMs = 0;
unsigned long lastHeartbeatMs = 0;
unsigned long lastWifiTryMs = 0;
unsigned long wifiBackoffMs = 2000UL;
bool wasWifiConnected = false;

void handleCommand(JsonObject cmd);

void applyPumpHardware(bool on) {
  pumpState = on;
  if (on) {
    pumpStartedMs = millis();
  } else {
    pumpStartedMs = 0;
  }

  int level = PUMP_ACTIVE_LOW ? (on ? LOW : HIGH) : (on ? HIGH : LOW);
  digitalWrite(PIN_PUMP, level);
  Serial.printf("[PUMP] GPIO %d -> %s (logic=%s)\n",
                PIN_PUMP,
                on ? "ON (NYALA)" : "OFF (MATI)",
                level == HIGH ? "HIGH" : "LOW");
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
  doc["door_open"]            = false;
  doc["pump_on"]              = pumpState;
  doc["led_on"]               = pumpState;
  doc["watering_mode"]        = "MANUAL";
  doc["wifi_rssi"]            = WiFi.RSSI();

  String body;
  serializeJson(doc, body);
  int code = http.POST(body);
  String resp = (code >= 200 && code < 300) ? http.getString() : "";
  Serial.printf("[ONLINE] Heartbeat -> HTTP %d | POMPA=%s | RSSI=%d dBm\n",
                code, pumpState ? "ON" : "OFF", WiFi.RSSI());
  http.end(); // Tutup socket TLS dulu sebelum memproses pending_commands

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

  // Kontrol utama: tombol Pompa penyiraman (Nyalakan / Matikan) di menu Kontrol
  if (strcmp(device, "pump") == 0) {
    if (strcmp(action, "on") == 0) {
      applyPumpHardware(true);
      sendAck(reqId, true, "Dinamo pompa air dinyalakan");
      heartbeatNeeded = true;
      return;
    }
    if (strcmp(action, "off") == 0) {
      applyPumpHardware(false);
      sendAck(reqId, true, "Dinamo pompa air dimatikan");
      heartbeatNeeded = true;
      return;
    }
  }

  // Juga terima tombol Safe Mode & Ping Status dari menu Debug
  if (strcmp(device, "system") == 0 && strcmp(action, "safe_mode") == 0) {
    applyPumpHardware(false);
    sendAck(reqId, true, "Safe mode: dinamo pompa air dimatikan");
    heartbeatNeeded = true;
    return;
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "ping_status") == 0) {
    sendAck(reqId, true, "ESP32 online (mode tes dinamo pompa air)");
    heartbeatNeeded = true;
    return;
  }

  if (strcmp(device, "system") == 0 && strcmp(action, "restart") == 0) {
    applyPumpHardware(false);
    sendAck(reqId, true, "ESP32 restart...");
    delay(300);
    ESP.restart();
    return;
  }

  sendAck(reqId, false, "Mode tes ini hanya mendukung kontrol Pompa Air");
}

void pollCommands() {
  WiFiClientSecure client;
  HTTPClient http;
  if (!startHttp(http, client, String("/api/v1/device/commands?device_id=") + DEVICE_ID)) return;

  int code = http.GET();
  String resp = (code == 200) ? http.getString() : "";
  http.end(); // Tutup socket TLS dulu sebelum memproses perintah & kirim ACK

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
  // Set kondisi mati SEBELUM pinMode OUTPUT agar relay tidak bunyi "klik" sesaat saat booting
  digitalWrite(PIN_PUMP, PUMP_ACTIVE_LOW ? HIGH : LOW);
  pinMode(PIN_PUMP, OUTPUT);
  applyPumpHardware(false);

  Serial.begin(115200);
  delay(200);
  Serial.printf("\n[BOOT] SmartHome Test 1 Dinamo Pompa Air | GPIO=%d | ActiveLow=%s | Reset=%d\n",
                PIN_PUMP, PUMP_ACTIVE_LOW ? "YES" : "NO", (int)esp_reset_reason());

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  maintainWifiNonBlocking();
}

void loop() {
  unsigned long now = millis();

  // Safety auto-off: matikan pompa otomatis jika menyala melebihi batas aman
  if (pumpState && MAX_PUMP_RUNTIME_MS > 0 && (now - pumpStartedMs >= MAX_PUMP_RUNTIME_MS)) {
    Serial.println("[SAFETY] Batas waktu pompa tercapai -> mematikan pompa otomatis.");
    applyPumpHardware(false);
    if (WiFi.status() == WL_CONNECTED) {
      sendHeartbeat();
    }
  }

  maintainWifiNonBlocking();
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  // Cek perintah Pompa ON/OFF setiap 2 detik
  if (now - lastPollMs >= 2000UL) {
    lastPollMs = now;
    pollCommands();
  }

  // Kirim status Online & status Pompa segera setelah ada perubahan, atau tiap 5 detik
  if (heartbeatNeeded || (now - lastHeartbeatMs >= 5000UL)) {
    heartbeatNeeded = false;
    lastHeartbeatMs = now;
    sendHeartbeat();
  }
}
