/*
  ====================================================================
  SmartHome ESP32 Remote Control Firmware (Arduino IDE Ready)
  ====================================================================
  Fungsi:
    - Kontrol jarak jauh 2 arah via Wi-Fi / Internet (HTTP/HTTPS)
      TANPA wajib install Mosquitto broker di PC.
    - Otomatis kirim telemetri sensor + langsung menerima antrean
      perintah dari Web Dashboard (Pintu, Pompa, LED, Buzzer, Mode,
      Aturan Otomasi, dan Recovery di menu Debug).
    - Mengirim ACK konfirmasi ke server setelah aksi dijalankan.
    - Dilengkapi safety interlock di sisi ESP32 (pompa OFF saat boot,
      batas durasi pompa, validasi sensor tanah, auto-close pintu).

  Library yang dibutuhkan di Arduino IDE:
    1. ESP32 Board Package (bawaan: WiFi.h, HTTPClient.h, WiFiClientSecure.h)
    2. ArduinoJson (by Benoit Blanchon, v6 atau v7)
    3. (Opsional jika pakai sensor fisik)
       - DHT sensor library (by Adafruit) -> ubah USE_DHT_LIBRARY jadi 1
       - ESP32Servo (by Kevin Harrington) -> ubah USE_SERVO_LIBRARY jadi 1

  Cara pakai cepat:
    1. Ubah WIFI_SSID & WIFI_PASSWORD sesuai Wi-Fi 2.4 GHz Anda.
    2. Ubah SERVER_BASE_URL:
       - Satu Wi-Fi lokal: "http://192.168.1.45:8000"
         (jalankan di PC: php artisan serve --host=0.0.0.0 --port=8000)
       - Jarak jauh beda kota/internet: "https://xxxx.ngrok-free.app"
         (jalankan di PC: ngrok http 8000)
    3. Pastikan DEVICE_TOKEN sama dengan IOT_DEVICE_TOKEN di file .env.
    4. Upload ke ESP32, lalu buka Serial Monitor 115200 baud.
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <WebServer.h>
#include <Preferences.h>
#include <ArduinoJson.h>

// Ubah ke 1 setelah library DHT / ESP32Servo terpasang di Arduino IDE
#define USE_DHT_LIBRARY   0
#define USE_SERVO_LIBRARY 0
// 1 = Verifikasi TLS HTTPS dengan ISRG Root X1 (Let's Encrypt / Vercel). Ubah ke 0 untuk dev cert lokal.
#define USE_TLS_VERIFY    1

// ISRG Root X1 (berlaku s/d 2035 — digunakan oleh Vercel & Let's Encrypt)
static const char* ISRG_ROOT_X1 = \
"-----BEGIN CERTIFICATE-----\n" \
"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\n" \
"-----END CERTIFICATE-----\n";

#if USE_DHT_LIBRARY
  #include <DHT.h>
#endif
#if USE_SERVO_LIBRARY
  #include <ESP32Servo.h>
#endif

// ==================== KONFIGURASI DEFAULT (BISA DIUBAH LEWAT PORTAL WIFI AP) ====================
const char* DEFAULT_WIFI_SSID       = "GANTI_NAMA_WIFI_2_4GHZ";
const char* DEFAULT_WIFI_PASSWORD   = "GANTI_PASSWORD_WIFI";
const char* DEFAULT_SERVER_BASE_URL = "https://smarthome-fawn.vercel.app";
const char* DEFAULT_DEVICE_ID       = "esp32-main";
const char* DEFAULT_DEVICE_TOKEN    = "GANTI_DENGAN_TOKEN_PERANGKAT_ANDA";

// Runtime config (disimpan otomatis di NVS flash ESP32 via Preferences)
String cfgWifiSsid;
String cfgWifiPass;
String cfgServerUrl;
String cfgDeviceId;
String cfgDeviceToken;

const int PIN_SETUP_BUTTON = 0; // Tombol BOOT bawaan ESP32 (tahan 3 detik untuk buka Wi-Fi Setup Portal)
Preferences prefs;
WebServer   portalServer(80);
bool        portalMode      = false;
int         wifiFailCount   = 0;
unsigned long bootBtnHoldAt = 0;

// ==================== MAPPING PIN GPIO ESP32 ====================
// Sesuaikan dengan rangkaian fisik Anda
const int PIN_DHT        = 4;
const int PIN_SOIL_ADC   = 34; // Input ADC (maks 3.3V)
const int PIN_LDR_ADC    = 35; // Input ADC (maks 3.3V)
const int PIN_TRIG       = 5;
const int PIN_ECHO       = 18;
const int PIN_SERVO_DOOR = 13;
const int PIN_RELAY_PUMP = 26; // Relay aktif LOW atau HIGH (atur RELAY_ACTIVE_LOW di bawah)
const int PIN_LED        = 2;  // LED bawaan ESP32 (GPIO 2) - cocok untuk tes langsung!
const int PIN_BUZZER     = 27;

const bool RELAY_ACTIVE_LOW = true; // true jika modul relay menyala saat LOW
const int DOOR_CLOSED_ANGLE = 0;
const int DOOR_OPEN_ANGLE   = 90;

// ==================== INTERVAL & TIMER ====================
const unsigned long TELEMETRY_INTERVAL_MS = 5000UL; // Kirim sensor setiap 5 detik
const unsigned long POLL_INTERVAL_MS      = 2000UL; // Cek perintah jarak jauh setiap 2 detik

// ==================== STATE PERANGKAT ====================
#if USE_DHT_LIBRARY
  DHT dht(PIN_DHT, DHT22);
#endif
#if USE_SERVO_LIBRARY
  Servo doorServo;
#endif

bool doorOpen         = false;
bool pumpOn           = false;
bool ledOn            = false;
bool buzzerOn         = false;
bool wateringLockout  = false;
bool doorLockout      = false;
String wateringMode   = "AUTO";

// Aturan otomasi (akan disinkronkan dari server saat boot & saat diubah di web)
bool ruleAutoWatering       = true;
int  soilThresholdPercent   = 35;
bool ruleDoorAutoClose      = true;
int  doorAutoCloseSeconds   = 5;
bool rulePumpSafety         = true;
int  pumpMaxRuntimeSeconds  = 15;

unsigned long lastTelemetryAt = 0;
unsigned long lastPollAt      = 0;
unsigned long lastWifiTryAt   = 0;
unsigned long wifiBackoffMs   = 2000UL;
bool          wasWifiConnected = false;
unsigned long pumpStartedAt   = 0;
unsigned long doorOpenedAt    = 0;
bool pendingRestart           = false;
unsigned long restartAt       = 0;

// ==================== HELPER HTTP (SUPPORT HTTP & HTTPS + TLS VERIFY) ====================
bool beginApiClient(HTTPClient& http, WiFiClient& plainClient, WiFiClientSecure& secureClient, const String& path) {
  String base = cfgServerUrl;
  while (base.endsWith("/")) base.remove(base.length() - 1);
  String url = base + path;
  bool ok = false;
  if (url.startsWith("https://")) {
    #if USE_TLS_VERIFY
      secureClient.setCACert(ISRG_ROOT_X1);
    #else
      secureClient.setInsecure();
    #endif
    ok = http.begin(secureClient, url);
  } else {
    ok = http.begin(plainClient, url);
  }
  if (ok) {
    http.setTimeout(6000);
    http.addHeader("X-Device-Token", cfgDeviceToken);
    http.addHeader("Accept", "application/json");
    http.addHeader("Content-Type", "application/json");
    http.addHeader("ngrok-skip-browser-warning", "true");
  }
  return ok;
}

void loadConfigFromNvs() {
  prefs.begin("smarthome", true);
  cfgWifiSsid    = prefs.getString("ssid", DEFAULT_WIFI_SSID);
  cfgWifiPass    = prefs.getString("pass", DEFAULT_WIFI_PASSWORD);
  cfgServerUrl   = prefs.getString("url", DEFAULT_SERVER_BASE_URL);
  cfgDeviceId    = prefs.getString("devid", DEFAULT_DEVICE_ID);
  cfgDeviceToken = prefs.getString("token", DEFAULT_DEVICE_TOKEN);
  prefs.end();
}

void writeRelay(bool on);

void startSetupPortal() {
  if (portalMode) return;
  portalMode = true;
  writeRelay(false); // Pastikan pompa aman OFF saat masuk mode setup
  WiFi.disconnect(true);
  WiFi.mode(WIFI_AP);
  WiFi.softAP("SmartHome-Setup");
  Serial.println("[PORTAL] Wi-Fi AP aktif: SSID=SmartHome-Setup | Buka http://192.168.4.1");

  portalServer.on("/", HTTP_GET, []() {
    String html = F("<!doctype html><html lang='id'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>SmartHome ESP32 Setup</title>"
      "<style>body{font-family:sans-serif;background:#132238;color:#fff;padding:24px;max-width:420px;margin:auto}label{display:block;margin:12px 0 4px;font-size:13px}"
      "input{width:100%;padding:10px;border-radius:8px;border:0;box-sizing:border-box}button{margin-top:16px;width:100%;padding:12px;border:0;border-radius:10px;background:#25865d;color:#fff;font-weight:700}</style></head><body>"
      "<h2>Setup ESP32 SmartHome</h2><form method='POST' action='/save'>");
    html += "<label>Wi-Fi SSID (2.4 GHz)</label><input name='ssid' value='" + cfgWifiSsid + "' required>";
    html += "<label>Password Wi-Fi</label><input type='password' name='pass' value='" + cfgWifiPass + "'>";
    html += "<label>Server URL</label><input name='url' value='" + cfgServerUrl + "' required>";
    html += "<label>Device ID</label><input name='devid' value='" + cfgDeviceId + "' required>";
    html += "<label>Device Token</label><input name='token' value='" + cfgDeviceToken + "' required>";
    html += F("<button type='submit'>Simpan &amp; Restart</button></form></body></html>");
    portalServer.send(200, "text/html", html);
  });

  portalServer.on("/save", HTTP_POST, []() {
    prefs.begin("smarthome", false);
    if (portalServer.hasArg("ssid"))  prefs.putString("ssid", portalServer.arg("ssid"));
    if (portalServer.hasArg("pass"))  prefs.putString("pass", portalServer.arg("pass"));
    if (portalServer.hasArg("url"))   prefs.putString("url", portalServer.arg("url"));
    if (portalServer.hasArg("devid")) prefs.putString("devid", portalServer.arg("devid"));
    if (portalServer.hasArg("token")) prefs.putString("token", portalServer.arg("token"));
    prefs.end();
    portalServer.send(200, "text/html", "<h3>Konfigurasi tersimpan. ESP32 restart...</h3>");
    delay(800);
    ESP.restart();
  });

  portalServer.begin();
}

void sendDeviceLog(const char* level, const char* module, const char* code, const char* message) {
  if (WiFi.status() != WL_CONNECTED) return;
  WiFiClient plainClient;
  WiFiClientSecure secureClient;
  HTTPClient http;
  if (!beginApiClient(http, plainClient, secureClient, "/api/v1/device/log")) return;

  JsonDocument doc;
  doc["device_id"] = cfgDeviceId;
  doc["level"]     = level;
  doc["module"]    = module;
  doc["code"]      = code;
  doc["message"]   = message;

  String body;
  serializeJson(doc, body);
  int httpCode = http.POST(body);
  Serial.printf("[LOG] %s (%s) -> HTTP %d\n", code, level, httpCode);
  http.end();
}

void sendAck(const char* requestId, bool accepted, const String& message) {
  if (WiFi.status() != WL_CONNECTED || strlen(requestId) == 0) return;
  WiFiClient plainClient;
  WiFiClientSecure secureClient;
  HTTPClient http;
  if (!beginApiClient(http, plainClient, secureClient, "/api/v1/device/ack")) return;

  JsonDocument doc;
  doc["device_id"]  = DEVICE_ID;
  doc["request_id"] = requestId;
  doc["accepted"]   = accepted;
  doc["message"]    = message;

  String body;
  serializeJson(doc, body);
  int httpCode = http.POST(body);
  Serial.printf("[ACK] %s accepted=%d -> HTTP %d\n", requestId, accepted ? 1 : 0, httpCode);
  http.end();
}

// ==================== AKTUATOR HARDWARE ====================
void writeRelay(bool on) {
  pumpOn = on;
  digitalWrite(PIN_RELAY_PUMP, (RELAY_ACTIVE_LOW ? !on : on) ? HIGH : LOW);
  if (on) pumpStartedAt = millis();
}

bool setDoor(const char* action, String& msg) {
  if (strcmp(action, "open") == 0) {
    if (doorLockout) {
      msg = "Pintu terkunci (door_lockout aktif)";
      return false;
    }
    doorOpen = true;
    doorOpenedAt = millis();
    #if USE_SERVO_LIBRARY
      doorServo.write(DOOR_OPEN_ANGLE);
    #endif
    msg = "Pintu utama dibuka";
    return true;
  }
  if (strcmp(action, "close") == 0) {
    doorOpen = false;
    #if USE_SERVO_LIBRARY
      doorServo.write(DOOR_CLOSED_ANGLE);
    #endif
    msg = "Pintu utama dikunci";
    return true;
  }
  msg = "Aksi pintu tidak valid";
  return false;
}

bool isSoilSensorValid(int raw) {
  return raw > 5 && raw < 4090;
}

bool setPump(const char* action, String& msg) {
  if (strcmp(action, "off") == 0) {
    writeRelay(false);
    msg = "Pompa dimatikan";
    return true;
  }
  if (strcmp(action, "on") == 0) {
    int soilRaw = analogRead(PIN_SOIL_ADC);
    if (wateringLockout) {
      msg = "Pompa ditolak: safety lockout aktif";
      return false;
    }
    #if USE_DHT_LIBRARY
      if (!isSoilSensorValid(soilRaw)) {
        msg = "Pompa ditolak: sensor tanah tidak valid";
        return false;
      }
    #endif
    writeRelay(true);
    msg = "Pompa dinyalakan";
    return true;
  }
  msg = "Aksi pompa tidak valid";
  return false;
}

bool setLed(const char* action, String& msg) {
  if (strcmp(action, "on") == 0) ledOn = true;
  else if (strcmp(action, "off") == 0) ledOn = false;
  else if (strcmp(action, "toggle") == 0) ledOn = !ledOn;
  else { msg = "Aksi LED tidak valid"; return false; }

  digitalWrite(PIN_LED, ledOn ? HIGH : LOW);
  msg = ledOn ? "LED menyala" : "LED mati";
  return true;
}

bool setBuzzer(const char* action, String& msg) {
  if (strcmp(action, "on") == 0) {
    buzzerOn = true;
    digitalWrite(PIN_BUZZER, HIGH);
    msg = "Buzzer menyala";
    return true;
  }
  if (strcmp(action, "off") == 0) {
    buzzerOn = false;
    digitalWrite(PIN_BUZZER, LOW);
    msg = "Buzzer dimatikan";
    return true;
  }
  if (strcmp(action, "beep") == 0) {
    digitalWrite(PIN_BUZZER, HIGH);
    delay(180);
    digitalWrite(PIN_BUZZER, LOW);
    buzzerOn = false;
    msg = "Buzzer test beep selesai";
    return true;
  }
  msg = "Aksi buzzer tidak valid";
  return false;
}

bool setWateringModeCmd(const char* action, String& msg) {
  if (strcmp(action, "auto") == 0) { wateringMode = "AUTO"; msg = "Mode penyiraman: AUTO"; return true; }
  if (strcmp(action, "manual") == 0) { wateringMode = "MANUAL"; msg = "Mode penyiraman: MANUAL"; return true; }
  msg = "Mode penyiraman tidak valid";
  return false;
}

bool applySystemRecovery(const char* action, const char* target, String& msg) {
  if (strcmp(action, "ping_status") == 0) {
    msg = "ESP32 merespons ping & menyinkronkan telemetri";
    return true;
  }
  if (strcmp(action, "safe_mode") == 0) {
    writeRelay(false);
    setDoor("close", msg);
    digitalWrite(PIN_BUZZER, LOW);
    buzzerOn = false;
    wateringMode = "MANUAL";
    sendDeviceLog("info", "recovery", "SAFE_MODE_APPLIED", "Safe Mode dijalankan: pompa OFF, pintu terkunci, mode MANUAL");
    msg = "Safe Mode aktif (semua aktuator aman)";
    return true;
  }
  if (strcmp(action, "reset_pump_lock") == 0) {
    writeRelay(false);
    wateringLockout = false;
    sendDeviceLog("info", "recovery", "PUMP_LOCK_RESET", "Safety lockout pompa direset dari Web Debug");
    msg = "Safety lockout pompa berhasil direset";
    return true;
  }
  if (strcmp(action, "reset_door_lockout") == 0) {
    doorLockout = false;
    setDoor("close", msg);
    sendDeviceLog("info", "recovery", "DOOR_LOCKOUT_RESET", "Lockout pintu direset dari Web Debug");
    msg = "Lockout pintu berhasil direset";
    return true;
  }
  if (strcmp(action, "reinit_sensor") == 0) {
    #if USE_DHT_LIBRARY
      if (strcmp(target, "dht") == 0 || strcmp(target, "all") == 0 || strlen(target) == 0) dht.begin();
    #endif
    #if USE_SERVO_LIBRARY
      if (strcmp(target, "servo") == 0 || strcmp(target, "all") == 0 || strlen(target) == 0) {
        doorServo.detach();
        doorServo.attach(PIN_SERVO_DOOR);
      }
    #endif
    sendDeviceLog("info", "recovery", "SENSOR_REINIT_OK", "Sensor/modul berhasil diinisialisasi ulang");
    msg = String("Re-init selesai untuk: ") + (strlen(target) ? target : "all");
    return true;
  }
  if (strcmp(action, "restart") == 0) {
    writeRelay(false);
    pendingRestart = true;
    restartAt = millis() + 800UL;
    sendDeviceLog("warning", "system", "ESP32_RESTARTING", "Restart jarak jauh diterima dari Web Debug");
    msg = "ESP32 akan restart dalam 1 detik";
    return true;
  }
  msg = "Perintah recovery tidak dikenali";
  return false;
}

bool isSafeOutputPin(int pin) {
  const int safePins[] = {2, 4, 5, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 25, 26, 27, 32, 33};
  for (int p : safePins) {
    if (p == pin) return true;
  }
  return false;
}

bool setManualLamp(const char* action, int pin, JsonArray pinsArr, String& msg) {
  if (strcmp(action, "all_on") == 0 || strcmp(action, "all_off") == 0) {
    bool turnOn = (strcmp(action, "all_on") == 0);
    int applied = 0;
    if (!pinsArr.isNull()) {
      for (JsonVariant v : pinsArr) {
        int p = v.as<int>();
        if (isSafeOutputPin(p)) {
          pinMode(p, OUTPUT);
          digitalWrite(p, turnOn ? HIGH : LOW);
          if (p == PIN_LED) ledOn = turnOn;
          applied++;
        }
      }
    }
    if (applied == 0) {
      pinMode(PIN_LED, OUTPUT);
      digitalWrite(PIN_LED, turnOn ? HIGH : LOW);
      ledOn = turnOn;
    }
    msg = turnOn ? "Semua lampu dinyalakan" : "Semua lampu dimatikan";
    return true;
  }

  int targetPin = (pin >= 0) ? pin : PIN_LED;
  if (!isSafeOutputPin(targetPin)) {
    msg = "Pin GPIO lampu tidak valid";
    return false;
  }
  pinMode(targetPin, OUTPUT);
  if (strcmp(action, "on") == 0) {
    digitalWrite(targetPin, HIGH);
    if (targetPin == PIN_LED) ledOn = true;
    msg = String("Lampu GPIO ") + targetPin + " dinyalakan";
    return true;
  }
  if (strcmp(action, "off") == 0) {
    digitalWrite(targetPin, LOW);
    if (targetPin == PIN_LED) ledOn = false;
    msg = String("Lampu GPIO ") + targetPin + " dimatikan";
    return true;
  }
  msg = "Aksi lampu tidak valid";
  return false;
}

// ==================== EKSEKUSI PERINTAH DARI WEB ====================
void executeCommandObject(JsonObject cmd) {
  const char* requestId = cmd["request_id"] | "";
  const char* device    = cmd["device"]     | "";
  const char* action    = cmd["action"]     | "";
  const char* target    = cmd["target"]     | "";

  Serial.printf("[CMD] id=%s device=%s action=%s target=%s\n", requestId, device, action, target);

  bool accepted = false;
  String ackMsg = "Perintah selesai dijalankan";

  if (strcmp(device, "door") == 0) {
    accepted = setDoor(action, ackMsg);
  } else if (strcmp(device, "pump") == 0) {
    accepted = setPump(action, ackMsg);
  } else if (strcmp(device, "led") == 0) {
    accepted = setLed(action, ackMsg);
  } else if (strcmp(device, "lamp") == 0) {
    int pin = cmd["pin"].is<int>() ? cmd["pin"].as<int>() : PIN_LED;
    JsonArray pinsArr = cmd["pins"].as<JsonArray>();
    accepted = setManualLamp(action, pin, pinsArr, ackMsg);
  } else if (strcmp(device, "buzzer") == 0) {
    accepted = setBuzzer(action, ackMsg);
  } else if (strcmp(device, "watering_mode") == 0) {
    accepted = setWateringModeCmd(action, ackMsg);
  } else if (strcmp(device, "system") == 0) {
    accepted = applySystemRecovery(action, target, ackMsg);
  } else if (strcmp(device, "automation") == 0) {
    const char* rule = cmd["rule"] | "";
    bool enabled = cmd["enabled"] | true;
    JsonObject cfg = cmd["config"].as<JsonObject>();
    if (strcmp(rule, "auto_watering") == 0) {
      ruleAutoWatering = enabled;
      if (cfg["soil_threshold"].is<int>()) soilThresholdPercent = cfg["soil_threshold"].as<int>();
      accepted = true;
      ackMsg = "Aturan auto_watering diperbarui";
    } else if (strcmp(rule, "door_auto_close") == 0) {
      ruleDoorAutoClose = enabled;
      if (cfg["close_after_seconds"].is<int>()) doorAutoCloseSeconds = cfg["close_after_seconds"].as<int>();
      accepted = true;
      ackMsg = "Aturan door_auto_close diperbarui";
    } else if (strcmp(rule, "pump_safety") == 0) {
      rulePumpSafety = enabled;
      if (cfg["max_runtime_seconds"].is<int>()) pumpMaxRuntimeSeconds = cfg["max_runtime_seconds"].as<int>();
      accepted = true;
      ackMsg = "Aturan pump_safety diperbarui";
    } else {
      ackMsg = "Rule otomasi tidak dikenali";
    }
  } else {
    ackMsg = "Perangkat tidak dikenali";
  }

  sendAck(requestId, accepted, ackMsg);
  if (!accepted) {
    sendDeviceLog("warning", "command", "COMMAND_REJECTED", ackMsg.c_str());
  }
}

// ==================== PEMBACAAN SENSOR & TELEMETRI ====================
float readDistanceCm() {
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);
  long duration = pulseIn(PIN_ECHO, HIGH, 25000UL);
  if (duration <= 0) return -1.0f;
  return (duration * 0.0343f) / 2.0f;
}

void sendTelemetryAndProcessCommands() {
  if (WiFi.status() != WL_CONNECTED) return;

  float tempC = 28.5f;
  float humPct = 65.0f;
  bool dhtOk = true;

  #if USE_DHT_LIBRARY
    tempC = dht.readTemperature();
    humPct = dht.readHumidity();
    dhtOk = !isnan(tempC) && !isnan(humPct);
  #endif

  int soilRaw = analogRead(PIN_SOIL_ADC);
  int lightRaw = analogRead(PIN_LDR_ADC);
  // Jika belum ada sensor tanah fisik terpasang (pin floating / 0), fallback ke nilai aman saat testing LED/Servo
  #if !USE_DHT_LIBRARY
    if (soilRaw <= 5 || soilRaw >= 4090) soilRaw = 1850;
  #endif

  bool soilOk = isSoilSensorValid(soilRaw);
  float soilPct = soilOk ? constrain(map(soilRaw, 4095, 1000, 0, 100), 0, 100) : 0.0f;
  float lightPct = constrain(map(lightRaw, 0, 4095, 0, 100), 0, 100);
  float distCm = readDistanceCm();
  bool motion = (distCm > 2.0f && distCm < 80.0f);

  // Aturan penyiraman otomatis lokal di ESP32
  if (wateringMode == "AUTO" && ruleAutoWatering && soilOk && !wateringLockout) {
    if (!pumpOn && soilPct < soilThresholdPercent) {
      writeRelay(true);
    } else if (pumpOn && soilPct >= soilThresholdPercent + 8) {
      writeRelay(false);
    }
  }

  WiFiClient plainClient;
  WiFiClientSecure secureClient;
  HTTPClient http;
  if (!beginApiClient(http, plainClient, secureClient, "/api/v1/device/telemetry")) return;

  JsonDocument doc;
  doc["device_id"] = cfgDeviceId;
  if (dhtOk) {
    doc["temperature_c"] = round(tempC * 10.0f) / 10.0f;
    doc["air_humidity_percent"] = round(humPct * 10.0f) / 10.0f;
    doc["dht_sensor"] = "OK";
  } else {
    doc["temperature_c"] = nullptr;
    doc["air_humidity_percent"] = nullptr;
    doc["dht_sensor"] = "ERROR";
  }
  doc["soil_raw"]         = soilRaw;
  doc["soil_percent"]     = soilPct;
  doc["soil_sensor"]      = soilOk ? "OK" : "ERROR";
  doc["light_raw"]        = lightRaw;
  doc["light_percent"]    = lightPct;
  if (distCm > 0) doc["distance_cm"] = round(distCm * 10.0f) / 10.0f;
  doc["door_open"]        = doorOpen;
  doc["motion_detected"]  = motion;
  doc["pump_on"]          = pumpOn;
  doc["led_on"]           = ledOn;
  doc["buzzer_on"]        = buzzerOn;
  doc["watering_mode"]    = wateringMode;
  doc["watering_lockout"] = wateringLockout;
  doc["door_lockout"]     = doorLockout;
  doc["wifi_rssi"]        = WiFi.RSSI();

  String body;
  serializeJson(doc, body);
  int httpCode = http.POST(body);
  if (httpCode >= 200 && httpCode < 300) {
    String resp = http.getString();
    JsonDocument respDoc;
    if (deserializeJson(respDoc, resp) == DeserializationError::Ok) {
      JsonArray cmds = respDoc["pending_commands"].as<JsonArray>();
      for (JsonObject cmd : cmds) {
        executeCommandObject(cmd);
      }
    }
    Serial.printf("[TELEMETRY] OK (%d) RSSI=%d dBm\n", httpCode, WiFi.RSSI());
  } else {
    Serial.printf("[TELEMETRY] Gagal HTTP %d\n", httpCode);
  }
  http.end();
}

void pollRemoteCommands() {
  if (WiFi.status() != WL_CONNECTED) return;
  WiFiClient plainClient;
  WiFiClientSecure secureClient;
  HTTPClient http;
  if (!beginApiClient(http, plainClient, secureClient, String("/api/v1/device/commands?device_id=") + cfgDeviceId)) return;

  int httpCode = http.GET();
  if (httpCode == 200) {
    String resp = http.getString();
    JsonDocument respDoc;
    if (deserializeJson(respDoc, resp) == DeserializationError::Ok) {
      JsonArray cmds = respDoc["commands"].as<JsonArray>();
      for (JsonObject cmd : cmds) {
        executeCommandObject(cmd);
      }
      if (cmds.size() > 0) {
        // Kirim telemetri langsung supaya status terbaru segera tampil di Web Dashboard
        http.end();
        sendTelemetryAndProcessCommands();
        return;
      }
    }
  }
  http.end();
}

void syncAutomationConfigOnBoot() {
  if (WiFi.status() != WL_CONNECTED) return;
  WiFiClient plainClient;
  WiFiClientSecure secureClient;
  HTTPClient http;
  if (!beginApiClient(http, plainClient, secureClient, "/api/v1/device/config")) return;

  int httpCode = http.GET();
  if (httpCode == 200) {
    JsonDocument doc;
    if (deserializeJson(doc, http.getString()) == DeserializationError::Ok) {
      JsonObject rules = doc["rules"].as<JsonObject>();
      if (rules["auto_watering"].is<JsonObject>()) {
        ruleAutoWatering = rules["auto_watering"]["enabled"] | true;
        soilThresholdPercent = rules["auto_watering"]["config"]["soil_threshold"] | 35;
      }
      if (rules["door_auto_close"].is<JsonObject>()) {
        ruleDoorAutoClose = rules["door_auto_close"]["enabled"] | true;
        doorAutoCloseSeconds = rules["door_auto_close"]["config"]["close_after_seconds"] | 5;
      }
      if (rules["pump_safety"].is<JsonObject>()) {
        rulePumpSafety = rules["pump_safety"]["enabled"] | true;
        pumpMaxRuntimeSeconds = rules["pump_safety"]["config"]["max_runtime_seconds"] | 15;
      }
      JsonArray lamps = doc["lamps"].as<JsonArray>();
      for (JsonObject l : lamps) {
        int pin = l["gpio_pin"] | -1;
        bool on = l["is_on"] | false;
        if (isSafeOutputPin(pin)) {
          pinMode(pin, OUTPUT);
          digitalWrite(pin, on ? HIGH : LOW);
          if (pin == PIN_LED) ledOn = on;
        }
      }
      Serial.println("[CONFIG] Aturan otomasi & status lampu manual tersinkronisasi.");
    }
  }
  http.end();
}

void maintainWifiNonBlocking() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wasWifiConnected) {
      wasWifiConnected = true;
      wifiFailCount = 0;
      wifiBackoffMs = 2000UL;
      Serial.printf("[WIFI] Terhubung! IP ESP32: %s | RSSI: %d dBm\n",
                    WiFi.localIP().toString().c_str(), WiFi.RSSI());
      syncAutomationConfigOnBoot();
      sendTelemetryAndProcessCommands();
    }
    return;
  }

  wasWifiConnected = false;
  unsigned long now = millis();
  if (lastWifiTryAt == 0 || (now - lastWifiTryAt >= wifiBackoffMs)) {
    lastWifiTryAt = now;
    wifiFailCount++;
    if (wifiFailCount >= 5 && cfgWifiSsid == "GANTI_NAMA_WIFI_2_4GHZ") {
      startSetupPortal();
      return;
    }
    Serial.printf("[WIFI] Menghubungkan ulang ke %s (retry %lus)...\n",
                  cfgWifiSsid.c_str(), wifiBackoffMs / 1000UL);
    WiFi.disconnect(false);
    WiFi.begin(cfgWifiSsid.c_str(), cfgWifiPass.c_str());
    wifiBackoffMs = min(wifiBackoffMs * 2UL, 30000UL);
  }
}

void enforceHardwareSafetyTimers() {
  // 1. Safety timeout pompa (wajib aktif di firmware!)
  if (pumpOn && rulePumpSafety && (millis() - pumpStartedAt >= (unsigned long)pumpMaxRuntimeSeconds * 1000UL)) {
    writeRelay(false);
    wateringLockout = true;
    Serial.println("[SAFETY] Pompa dihentikan otomatis (PUMP_MAX_RUNTIME)");
    sendDeviceLog("warning", "pump", "PUMP_MAX_RUNTIME", "Pompa dihentikan otomatis karena melebihi batas durasi aman");
    sendTelemetryAndProcessCommands();
  }

  // 2. Auto-close pintu otomatis
  if (doorOpen && ruleDoorAutoClose && (millis() - doorOpenedAt >= (unsigned long)doorAutoCloseSeconds * 1000UL)) {
    String dummy;
    setDoor("close", dummy);
    Serial.println("[SAFETY] Pintu dikunci otomatis setelah timer selesai.");
    sendTelemetryAndProcessCommands();
  }
}

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.printf("\n[BOOT] SmartHome ESP32 Remote | Reset reason=%d | Free heap=%u bytes\n",
                (int)esp_reset_reason(), (unsigned)ESP.getFreeHeap());

  pinMode(PIN_SETUP_BUTTON, INPUT_PULLUP);
  loadConfigFromNvs();

  // Pastikan semua aktuator OFF saat boot
  pinMode(PIN_RELAY_PUMP, OUTPUT);
  writeRelay(false);
  pinMode(PIN_LED, OUTPUT);
  digitalWrite(PIN_LED, LOW);
  pinMode(PIN_BUZZER, OUTPUT);
  digitalWrite(PIN_BUZZER, LOW);
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);

  #if USE_DHT_LIBRARY
    dht.begin();
  #endif
  #if USE_SERVO_LIBRARY
    doorServo.attach(PIN_SERVO_DOOR);
    doorServo.write(DOOR_CLOSED_ANGLE);
  #endif

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  maintainWifiNonBlocking();
}

void loop() {
  // Tahan tombol BOOT (GPIO 0) selama 3 detik untuk membuka Wi-Fi Setup Portal
  if (digitalRead(PIN_SETUP_BUTTON) == LOW) {
    if (bootBtnHoldAt == 0) bootBtnHoldAt = millis();
    else if (!portalMode && (millis() - bootBtnHoldAt >= 3000UL)) {
      startSetupPortal();
    }
  } else {
    bootBtnHoldAt = 0;
  }

  if (portalMode) {
    portalServer.handleClient();
    return;
  }

  if (pendingRestart && (long)(millis() - restartAt) >= 0) {
    ESP.restart();
  }

  // Safety timers ALWAYS run first even when Wi-Fi is disconnected!
  enforceHardwareSafetyTimers();

  maintainWifiNonBlocking();
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  unsigned long now = millis();
  if (now - lastPollAt >= POLL_INTERVAL_MS) {
    lastPollAt = now;
    pollRemoteCommands();
  }

  if (now - lastTelemetryAt >= TELEMETRY_INTERVAL_MS) {
    lastTelemetryAt = now;
    sendTelemetryAndProcessCommands();
  }
}
