# Guia de release — NPShop (Android + iOS)

## Pré-requisitos (servidor de build)
- Flutter 3.44.4 (instalado em `/opt/flutter`)
- Android SDK (instalado em `/opt/android-sdk`; platform 35, build-tools 35.0.0)
- JDK 17+ (há OpenJDK 21 no sistema)
- Para iOS: macOS com Xcode (não disponível neste servidor Linux)

Variáveis de ambiente para builds Android:
```bash
export PATH="$PATH:/opt/flutter/bin"
export ANDROID_SDK_ROOT=/opt/android-sdk
export ANDROID_HOME=/opt/android-sdk
```

## Versionamento
A versão fica em `pubspec.yaml`: `version: 1.0.0+1` → `versionName 1.0.0`,
`versionCode 1`. **Incremente o `+N`** (versionCode) a cada envio para a Play.

## Assinatura (Android) — JÁ CONFIGURADA
- Keystore de upload: `android/app/upload-keystore.jks` (alias `upload`).
- Credenciais: `android/key.properties` (NÃO versionado — está no .gitignore).
- `android/app/build.gradle.kts` carrega o key.properties e assina o release;
  se o arquivo não existir, cai na chave de debug (para CI/dev).

> ⚠️ **Guarde a keystore e as senhas em local seguro.** Perder a chave de upload
> impede atualizar o app na Play (a menos que use Play App Signing com chave de
> upload redefinível). Faça backup de `upload-keystore.jks` + `key.properties`.

Conferir o fingerprint (para Play App Signing / serviços que pedem SHA):
```bash
keytool -list -v -keystore android/app/upload-keystore.jks -alias upload
```

## Build Android (Play Store)
```bash
cd mobile
flutter clean && flutter pub get
flutter build appbundle --release        # gera o .aab para a Play
# saída: build/app/outputs/bundle/release/app-release.aab
```
APK (teste direto em device, não para a Play):
```bash
flutter build apk --release
```

## Ícone e splash (já gerados; regerar se trocar a arte)
```bash
dart run flutter_launcher_icons
dart run flutter_native_splash:create
```

## Build iOS (App Store) — em macOS
```bash
cd mobile
flutter build ipa --release
# Abrir ios/Runner.xcworkspace no Xcode, configurar Team/Signing,
# e enviar via Xcode Organizer ou `xcrun altool`/Transporter.
```
Bundle id: `org.npshop.app`. Configure o app em App Store Connect com esse id.

## Configuração de ambiente da API
O app aponta para `https://example.com/api` por padrão (`lib/core/config.dart`).
Para apontar outro ambiente sem editar código:
```bash
flutter build appbundle --release \
  --dart-define=NPSHOP_API_BASE=https://staging.example.com/api \
  --dart-define=NPSHOP_SITE_BASE=https://staging.example.com
```

## Checklist antes de enviar
- [ ] `flutter analyze` sem erros
- [ ] versionCode incrementado
- [ ] Política de privacidade publicada em URL pública (ver PRIVACY_POLICY.md)
- [ ] Screenshots e ícone 512 (Play) / 1024 (App Store) prontos (ver LISTING.md)
- [ ] Testar login real, biblioteca, feed, logout num device/emulador
- [ ] Preencher Data Safety (Play) / App Privacy (App Store): coleta e-mail+nome,
      uso para funcionalidade do app, sem rastreamento de terceiros
