# zabbix-search-graph

[English](README.md) | [Українська](README.uk.md) | [Русский](README.ru.md)

Додає **пошук за назвами графіків** до глобального пошуку Zabbix.

За замовчуванням глобальний пошук Zabbix шукає лише серед вузлів мережі (Hosts), груп вузлів, шаблонів та груп шаблонів — і не шукає за назвами окремих графіків. Цей проєкт містить готові фронтенд-модулі для сучасних версій Zabbix (**7.0 LTS** та **8.0 LTS**), а також застарілі патчі для Zabbix **4.x**.

## Підтримувані версії

| Версія Zabbix | Спосіб встановлення | Каталог / Файл |
| :--- | :--- | :--- |
| **Zabbix 8.0 LTS** | Фронтенд-модуль | `modules/zabbix-8.0-lts/search_graph/` |
| **Zabbix 7.0 LTS** | Фронтенд-модуль | `modules/zabbix-7.0-lts/search_graph/` |
| **Zabbix 4.4.7** | Патч системного файлу | `zabbix-v4.4.7-search-graph.php` |
| **Zabbix 4.2.x – 4.4.6** | Патч системного файлу | `zabbix-v4.2.x_to_v4.4.6-search-graph.php` |
| **Zabbix 4.0.x** | Патч системного файлу | `zabbix-v4.0.x-search-graph.php` |

---

## Встановлення (Zabbix 7.0 LTS та 8.0 LTS — Фронтенд-модуль)

Використання фронтенд-модуля **не змінює системні файли Zabbix** і зберігається після оновлення пакетів.

1. Скопіюйте папку `search_graph` для вашої версії Zabbix у каталог `modules/` вебінтерфейсу Zabbix (зазвичай `/usr/share/zabbix/modules/` або `/usr/share/zabbix/ui/modules/`):

   **Для Zabbix 7.0 LTS:**
   ```bash
   cp -r modules/zabbix-7.0-lts/search_graph /usr/share/zabbix/modules/
   ```

   **Для Zabbix 8.0 LTS:**
   ```bash
   cp -r modules/zabbix-8.0-lts/search_graph /usr/share/zabbix/modules/
   ```

2. Переконайтеся, що користувач вебсервера має права на читання каталогу модуля (наприклад, `chown -R www-data:www-data /usr/share/zabbix/modules/search_graph` або `apache:apache`).
3. У вебінтерфейсі Zabbix перейдіть до **Administration → General → Modules** (*Адміністрування → Загальні → Модулі*).
4. Натисніть **Scan directory** (*Сканувати каталог*).
5. Знайдіть у списку **Search Graphs** і натисніть **Disabled**, щоб увімкнути модуль (**Enabled**).

### Встановлення в Docker (через монтування тому / Volume)

Якщо вебінтерфейс Zabbix запущено в Docker (`zabbix/zabbix-web-nginx-mysql`, `zabbix/zabbix-web-apache-mysql` тощо), примонтуйте том для модулів у `/usr/share/zabbix/modules` (або безпосередньо каталог `search_graph` у `/usr/share/zabbix/modules/search_graph`):

**Docker Compose (`compose.yaml` / `docker-compose.yml`):**
```yaml
services:
  zabbix-web:
    volumes:
      # Примонтуйте директорію модулів:
      - zabbix-modules:/usr/share/zabbix/modules:rw

volumes:
  zabbix-modules:
```
Скопіюйте папку модуля `search_graph` для вашої версії Zabbix у відповідний каталог у `/var/lib/docker/volumes/`.

**`docker run`:**
```bash
docker run -d --name zabbix-web \
  -v /path/to/zabbix-search-graph/modules/zabbix-7.0-lts/search_graph:/usr/share/zabbix/modules/search_graph:ro \
  zabbix/zabbix-web-nginx-mysql:alpine-7.0-latest
```

Після цього перестворіть або перезапустіть контейнер `zabbix-web`, перейдіть у **Administration → General → Modules**, натисніть **Scan directory** та увімкніть **Search Graphs**.
*(Примітка: переконайтеся, що на хості каталог має права на читання для всіх користувачів, наприклад `chmod -R a+rX search_graph`, щоб вебсервер у контейнері міг його прочитати.)*

### Що робить модуль
- Перевизначає вбудовану дію `search` (`CControllerSearch`) через `manifest.json`.
- Виконує запит `API::Graph()->get()` для пошуку графіків вузлів за підрядком (`templated => false`, `expandName => true`, `searchByAny => true`, з урахуванням ліміту `rows_per_page`).
- Додає згортаний блок **Graphs** на сторінку результатів глобального пошуку з колонками:
  - **Graphs**: пряме посилання на `Monitoring → Hosts → Graphs` (`action=charts.view`) з фільтром за вузлом та назвою графіка.
  - **Host name** та **Visible name**: посилання на налаштування вузла (`action=host.edit` у 7.0 LTS / `action=popup&popup=host.edit` у 8.0 LTS) для користувачів із правами редагування.

---

## Застаріле встановлення (Zabbix 4.x)

Для Zabbix 4.x потрібно вручну змінити системний файл пошуку:

- **Zabbix 4.0.x**: Додайте код із файлу `zabbix-v4.0.x-search-graph.php` у `/usr/share/zabbix/search.php` перед рядками:
  ```php
  (new CWidget())
      ->setTitle(_('Search').':'.SPACE.$search)
      ->addItem(new CDiv($widgets))
      ->show();

  require_once dirname(__FILE__).'/include/page_footer.php';
  ```

- **Zabbix 4.2.x – 4.4.7**: Додайте код із файлу `zabbix-v4.2.x_to_v4.4.6-search-graph.php` або `zabbix-v4.4.7-search-graph.php` у `/usr/share/zabbix/app/views/search.php` перед рядками:
  ```php
  (new CWidget())
      ->setTitle(_('Search').': '.$data['search'])
      ->addItem(new CDiv($widgets))
      ->show();
  ```
