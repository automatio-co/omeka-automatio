# Automatio for Omeka S

Look up the things in your collection on the web, without leaving Omeka S. The module adds a "Research" button to every item. The [Automatio](https://automatio.ai) agent searches the web, opens public pages, compares them, and answers with its sources. You save the answer to the item as a private description, and publish from it what you have checked.

- **From an item.** The question is filled in from the title, creator, date, type, place and identifier of the item. You read it, change it, and start.
- **Without an item.** On the page "Automatio research" you can research a question, write a draft text, check the statements of a text, or read one public page. An answer can be saved as a new private item.
- **Private first.** An answer is saved as a private value. Visitors do not see it until somebody makes it public.

It needs an API key of an Automatio account; each question spends credits of that account. English and German.

![The question about an item](https://raw.githubusercontent.com/automatio-co/omeka-automatio/main/docs/question.png)

![The answer as a private description](https://raw.githubusercontent.com/automatio-co/omeka-automatio/main/docs/item.png)

## Install

1. Download `AutomatioResearch.zip` from the [releases](https://github.com/automatio-co/omeka-automatio/releases) and unpack it in the folder `modules` of Omeka S. The folder must be named `AutomatioResearch`.
2. Install the module on the page "Modules" of the admin area.
3. Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys), switch on agent runs for it and give it a credit limit. New accounts start with 1,000 free credits, without a card.
4. Enter the key in the settings of the module, and choose the roles that may use it.

To keep the key out of the database, put it in `config/local.config.php` instead:

```php
'automatio' => [
    'api_key' => '...',
],
```

Tested in a browser with Omeka S 4.3 on PHP 8.4 and Omeka S 4.1 on PHP 8.1.

## Who may use it

Administrators always may. Editors and reviewers may unless you change it, authors only when you allow it. Researchers may not. A person who may not change an item can research it but not save to it. A person can read only the tasks they started.

A task takes from ten seconds to several minutes. The browser asks for the result every few seconds, so no page waits, and you can leave the page and come back.

## What is sent where

Only the text in the form goes to automatio.ai, nothing else from your site. The question about an item uses its public values only. See the [privacy policy](https://automatio.ai/privacy). An AI writes the answers. Check the sources before you use them.

MIT licence. Questions: support@automatio.ai
