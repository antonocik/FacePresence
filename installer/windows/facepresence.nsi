Unicode true

!include "MUI2.nsh"

!ifndef SOURCE_DIR
  !define SOURCE_DIR "build\FacePresence"
!endif
!ifndef OUTPUT_FILE
  !define OUTPUT_FILE "FacePresence-Setup-Windows.exe"
!endif

!define APP_NAME "FacePresence"
!define APP_VERSION "1.0.0"
!define APP_PUBLISHER "FacePresence"
!define APP_UNINSTALL_KEY "Software\Microsoft\Windows\CurrentVersion\Uninstall\FacePresence"

Name "${APP_NAME}"
OutFile "${OUTPUT_FILE}"
InstallDir "$LOCALAPPDATA\FacePresence"
InstallDirRegKey HKCU "Software\FacePresence" "InstallDir"
RequestExecutionLevel user
SetCompressor /SOLID lzma
ShowInstDetails show
ShowUninstDetails show

!define MUI_ABORTWARNING
!insertmacro MUI_PAGE_WELCOME
!insertmacro MUI_PAGE_DIRECTORY
!insertmacro MUI_PAGE_INSTFILES
!insertmacro MUI_PAGE_FINISH
!insertmacro MUI_UNPAGE_CONFIRM
!insertmacro MUI_UNPAGE_INSTFILES
!insertmacro MUI_LANGUAGE "Indonesian"

Section "FacePresence" SecMain
  SetShellVarContext current
  SetOutPath "$INSTDIR"
  File /r "${SOURCE_DIR}\*.*"

  WriteRegStr HKCU "Software\FacePresence" "InstallDir" "$INSTDIR"
  WriteRegStr HKCU "${APP_UNINSTALL_KEY}" "DisplayName" "${APP_NAME}"
  WriteRegStr HKCU "${APP_UNINSTALL_KEY}" "DisplayVersion" "${APP_VERSION}"
  WriteRegStr HKCU "${APP_UNINSTALL_KEY}" "Publisher" "${APP_PUBLISHER}"
  WriteRegStr HKCU "${APP_UNINSTALL_KEY}" "UninstallString" "$INSTDIR\Uninstall.exe"
  WriteUninstaller "$INSTDIR\Uninstall.exe"

  CreateDirectory "$SMPROGRAMS\FacePresence"
  CreateShortCut "$SMPROGRAMS\FacePresence\Setup FacePresence.lnk" "$INSTDIR\installer\windows\install.bat"
  CreateShortCut "$DESKTOP\FacePresence.lnk" "$INSTDIR\installer\windows\install.bat"
SectionEnd

Function .onInstSuccess
  MessageBox MB_YESNO|MB_ICONQUESTION "Instalasi file selesai. Jalankan setup database dan mulai FacePresence sekarang?" IDNO done
  ExecShell "open" "$INSTDIR\installer\windows\install.bat"
  done:
FunctionEnd

Section "Uninstall"
  SetShellVarContext current
  Delete "$DESKTOP\FacePresence.lnk"
  Delete "$SMPROGRAMS\FacePresence\FacePresence.lnk"
  Delete "$SMPROGRAMS\FacePresence\Setup FacePresence.lnk"
  RMDir "$SMPROGRAMS\FacePresence"
  DeleteRegKey HKCU "${APP_UNINSTALL_KEY}"
  DeleteRegKey HKCU "Software\FacePresence"
  RMDir /r "$INSTDIR"
SectionEnd
