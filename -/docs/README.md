# std-tags — теги

- **Namespace:** `std\tags`
- **Путь:** `modules/std-tags`
- **Тип:** master
- **Хелпер:** `tags($instance = '')` → `\std\tags\Svc::getInstance($instance)`
- **Зависимости:** Eloquent, `std\redis` (`redis()`), `std\ui` (button/dialogs), `ewma-data-sets` нет.

## Назначение

Простые **теги** с привязкой к любым моделям (полиморфно) и группировкой по **instance**. Тег — просто имя в рамках instance; «навешивание» — запись в pivot-таблице. Есть UI: показ тегов у объекта и панель прикрепления (для суперпользователя).

## Данные (схемы в модуле нет)

Таблица `std_tags`:

| Колонка | Тип |
|---|---|
| id | int AI |
| instance | varchar |
| name | varchar |

Таблица `std_tags_tagged` (pivot):

| Колонка | Тип |
|---|---|
| id | int AI |
| target_type, target_id | varchar, int (morph) |
| tag_id | int |

Модели: `std\tags\models\Tag` (`tagged()` — hasMany), `Tagged` (`target()` — morphTo, `tag()` — belongsTo).

> `-/schemas` отсутствует — таблицы уже есть в БД. При установке модуля схему надо воссоздать (см. `docs/architecture/models-and-schemas.md`).

## Сервис — `std\tags\Svc`

Синглтон на instance (`Svc::getInstance($instance)`), при создании **загружает** все теги instance в память (`tagsById`, `tagsByName`, `idsByName`).

| Метод | Что делает |
|---|---|
| `create($name)` | создать тег (если ещё нет), сбросить кеш |
| `delete(Tag)` | удалить тег и все привязки, сбросить кеш |
| `has($target, $tags)` | сколько из перечисленных тегов навешено на объект |
| `toggle($target, Tag)` | навесить/снять тег, сбросить кеш |
| `get($target)` | теги объекта (`name => Tag`), чистит «осиротевшие» pivot-записи |
| `getList($target)` | список имён тегов объекта |
| `getAll()` | все теги instance (по имени) |
| `getTargets($tags, $type = false)` | объекты, у которых есть указанные теги (опц. фильтр по классу), кеш в redis |
| `getColor(Tag)` | цвет тега (детерминированно по имени) |
| `with(Builder, $tags)` | заготовка (пустая) |
| `dropCache()` | `redis('std/tags:*')->drop()` |

### Цвета тегов

`getColor()` берёт палитру из файла `-/data/colors.txt` (по одному цвету в строке) и выбирает `hexdec(md5(name)[0..2]) % count`. Т.е. цвет стабилен для имени и равномерно распределён по палитре. (`-/data/-colors.txt` — альтернативная палитра, сейчас не используется.)

### Кеш

`getTargets()` кеширует результат в redis (`std/tags:targets`), ключ — `jmd5([tags, type])`. Любая мутация (`create/delete/toggle`) сбрасывает `std/tags:*`.

## Хелпер

```php
std\tags('tdui/company')->getTargets('Модификатор', \tdui\company\models\Area::class);
std\tags()->getList($model);
```

`instance` — произвольная строка-«пространство тегов» (например, `tdui/company`), позволяет не смешивать теги разных подсистем.

## UI (`-/controllers`)

- **`main`** — компактный показ тегов объекта (`tagsView()`), открытие панели прикрепления (только суперпользователь): `>xhr:openAttachPanel`. Требует `target` (packed-модель).
- **`main/attach`** — панель прикрепления: список всех тегов instance с отметкой «навешен», создание нового, удаление (через `std\ui\dialogs` + confirm).
- **`main/attach/xhr`** — `toggle`, `create`, `delete` (по `xpack`-моделям target/tag), после действия — перерисовка.
- **`main/xhr`** — `openAttachPanel` (вставляет панель в `.<nodeId>__attach_panel`).
- **`app/cache`** — `dropCache()` (redis `std/tags:*`).

Подключение:

```php
$this->c('\std\tags~:view|', ['target' => pack_model($model)]);
```

## Клиентская часть

- `-/js/main.js`, `-/js/main/attach.js` — открытие панели, toggle/создание/удаление.
- Шаблоны: `main.tpl` (теги + слот `__attach_panel`), `main/tags.tpl` (значки тегов), `main/attach.tpl` (панель с `hover_listen/hover_broadcast`).

## Замечания и ограничения

- `Svc` кеширует теги **в памяти** при создании; при изменении тегов извне (другой процесс) кеш инстанса может устареть (частично спасает redis-сброс для `getTargets`, но не для `tagsByName`).
- `getTargets()` возвращает **модели** целей; фильтр `$type` — по `instanceof`.
- `get()` удаляет pivot-записи, у которых пропал тег (самолечение).
- `with()` — пустая заготовка.
- Схем нет; `composer.json` отсутствует.

## Связанные документы

- `docs/architecture/models-and-schemas.md` — модели/схемы.
- Модуль `std-redis` (не документирован) — хелпер `redis()` (кеш).
