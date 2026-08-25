<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تبدیل صوت به نت موسیقی</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen flex items-center justify-center p-6">

    <div class="w-full max-w-xl bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <h1 class="text-2xl font-bold mb-2">تبدیل صوت به نت موسیقی</h1>
        <p class="text-gray-500 text-sm mb-6">
            یک فایل صوتی (ملودی یا قطعه چندصدایی) آپلود کن تا به MIDI و صفحه نت تبدیل بشه.
            خروجی شامل یک نسخه چاپی PDF و یک نمایش تعاملی برای تمرینه.
        </p>

        <form action="{{ route('transcribe.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">فایل صوتی</label>
                <input type="file" name="audio" accept="audio/*" required
                       class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4
                              file:rounded-lg file:border-0 file:bg-indigo-600 file:text-white
                              file:cursor-pointer hover:file:bg-indigo-700">
                <p class="text-xs text-gray-400 mt-1">فرمت‌های مجاز: mp3, wav, m4a, ogg, flac (حداکثر ۵۰ مگابایت)</p>
            </div>

            @error('audio')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                شروع تبدیل
            </button>
        </form>

        <p class="text-xs text-gray-400 mt-6">
            نکته: دقتِ استخراج روی قطعات چندصدایی متراکم کامل نیست؛ خروجی رو می‌تونی در MuseScore بازبینی و اصلاح کنی.
        </p>
    </div>

</body>
</html>
