=== AI Hub for WordPress ===
Contributors: Alexlip531
Tags: ai, openai, chatgpt, deepseek, mistral, glm, mimo
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Универсальный мост к нескольким AI-провайдерам (OpenAI, Mimo, DeepSeek, Z.ai, Mistral, Anthropic, Google Gemini). Шорткоды [ai_text] и [ai_chat], REST API, дашборд-виджет.

== Description ==

AI Hub позволяет подключить сразу несколько AI-провайдеров и переключаться между ними в любой момент. Поддерживаются:

* **OpenAI-совместимые** (OpenAI, Mimo, DeepSeek, Z.ai/GLM, Mistral, любой другой с /v1/chat/completions)
* **Anthropic** (Claude)
* **Google Gemini**

= Возможности =

* Управление провайдерами в админке (Settings → AI Hub)
* Тест соединения с каждым провайдером
* Шорткод `[ai_text]` для разовой генерации (с кешированием)
* Шорткод `[ai_chat]` для встраивания чат-виджета в посты/страницы
* REST API `POST /wp-json/ai-hub/v1/chat`
* Настройка температуры, max_tokens, системного промпта
* Опциональный доступ для неавторизованных пользователей

== Installation ==

1. Загрузите папку `wp-ai-hub` в `/wp-content/plugins/` или установите ZIP через админку.
2. Активируйте плагин в меню Plugins.
3. Перейдите в Settings → AI Hub для настройки провайдеров.
4. Предустановленные провайдеры уже содержат настройки для Mimo (с ключом из скриншота), OpenAI, DeepSeek, Z.ai, Mistral — нужно ввести свои API-ключи.

== Usage ==

= Шорткод [ai_text] =

Разовая генерация текста:

`
[ai_text prompt="Напиши SEO-описание для статьи про диабет" model="mimo-v2.5-pro" temperature="0.8"]
`

Содержимое шорткода как промпт:

`
[ai_text provider="deepseek"]Сгенерируй 5 заголовков для блога о здоровье[/ai_text]
`

= Шорткод [ai_chat] =

Чат-виджет:

`
[ai_chat title="AI Ассистент" placeholder="Спросите что-нибудь..." provider="mimo" model="mimo-v2.5-pro"]
`

= REST API =

`
POST /wp-json/ai-hub/v1/chat
Content-Type: application/json

{
  "provider": "mimo",
  "model": "mimo-v2.5-pro",
  "messages": [
    {"role": "user", "content": "Привет!"}
  ],
  "temperature": 0.7,
  "max_tokens": 1024
}
`

== Changelog ==

= 1.0.0 =
* Initial release.
* Поддержка OpenAI-совместимых, Anthropic и Gemini провайдеров.
* Шорткоды [ai_text] и [ai_chat].
* REST API endpoint /wp-json/ai-hub/v1/chat.
* Админ-страница с CRUD провайдеров и тестом соединения.
* Предустановленные провайдеры: Mimo, OpenAI, DeepSeek, Z.ai, Mistral.
