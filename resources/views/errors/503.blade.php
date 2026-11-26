<!DOCTYPE html>
<html lang="uz">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Izumrud</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#10271F;color:#F5F2E9;font:16px/1.6 system-ui,sans-serif;text-align:center;padding:24px}h1{font:500 2.4rem Georgia,serif;margin:0 0 12px}a{color:#E8E1D3}</style></head>
<body><main><h1>Izumrud</h1>
<p>Nimadir noto‘g‘ri ketdi. Keyinroq urinib ko‘ring.<br>Что-то пошло не так. Попробуйте позже.<br>Something went wrong. Please try again later.</p>
<p><a href="tel:{{ config('izumrud.contacts.phone') }}">{{ \App\Support\Phone::format(config('izumrud.contacts.phone')) }}</a> · <a href="{{ config('izumrud.contacts.telegram_url') }}">Telegram</a></p></main></body></html>
