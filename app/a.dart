import 'dart:io';

void main() async {
  final basePath = Directory.current.path;
  final foldersAndFiles = {
    'app/Services/': ['TelegramService.php', 'AIService.php', 'ProcessingService.php'],
    'app/Models/': ['User.php', 'Conversation.php', 'AIRequest.php', 'BotCommand.php'],
    'app/Jobs/': ['ProcessAIRequest.php', 'SendTelegramMessage.php'],
    'app/Http/Controllers/': ['TelegramController.php'],
    'app/Telegram/Commands/': [],
    'app/Telegram/Handlers/': [],
    'app/Telegram/Middleware/': [],
    'config/': ['telegram.php', 'ai-services.php'],
    'database/migrations/': [],
  };

  print('📁 در حال ایجاد ساختار فایل‌ها و پوشه‌ها...');

  for (final entry in foldersAndFiles.entries) {
    final folderPath = '$basePath/../${entry.key}';
    final dir = Directory(folderPath);
    if (!await dir.exists()) {
      await dir.create(recursive: true);
      print('✅ پوشه ساخته شد: ${dir.path}');
    }

    for (final file in entry.value) {
      final filePath = '$folderPath$file';
      final newFile = File(filePath);
      if (!await newFile.exists()) {
        await newFile.writeAsString('// $file\n');
        print('📄 فایل ساخته شد: $filePath');
      }
    }
  }

  print('\n🎉 همه پوشه‌ها و فایل‌ها ساخته شدند!');
}
