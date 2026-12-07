# zabbix-search-graph

[English](README.md) | [Українська](README.uk.md) | [Русский](README.ru.md)

Добавляет **поиск по названиям графиков** в глобальный поиск Zabbix.

По умолчанию глобальный поиск Zabbix ищет только по узлам сети (Hosts), группам узлов, шаблонам и группам шаблонов — и не ищет по названиям отдельных графиков. Этот проект предоставляет готовые фронтенд-модули для современных версий Zabbix (**7.0 LTS** и **8.0 LTS**), а также устаревшие патчи для Zabbix **4.x**.

## Поддерживаемые версии

| Версия Zabbix | Способ установки | Каталог / Файл |
| :--- | :--- | :--- |
| **Zabbix 8.0 LTS** | Фронтенд-модуль | `modules/zabbix-8.0-lts/search_graph/` |
| **Zabbix 7.0 LTS** | Фронтенд-модуль | `modules/zabbix-7.0-lts/search_graph/` |
| **Zabbix 4.4.7** | Патч системного файла | `zabbix-v4.4.7-search-graph.php` |
| **Zabbix 4.2.x – 4.4.6** | Патч системного файла | `zabbix-v4.2.x_to_v4.4.6-search-graph.php` |
| **Zabbix 4.0.x** | Патч системного файла | `zabbix-v4.0.x-search-graph.php` |

---

## Установка (Zabbix 7.0 LTS и 8.0 LTS — Фронтенд-модуль)

Использование фронтенд-модуля **не изменяет системные файлы Zabbix** и сохраняется при обновлении пакетов.

1. Скопируйте папку `search_graph` для вашей версии Zabbix в каталог `modules/` веб-интерфейса Zabbix (обычно `/usr/share/zabbix/modules/` или `/usr/share/zabbix/ui/modules/`):

   **Для Zabbix 7.0 LTS:**
   ```bash
   cp -r modules/zabbix-7.0-lts/search_graph /usr/share/zabbix/modules/
   ```

   **Для Zabbix 8.0 LTS:**
   ```bash
   cp -r modules/zabbix-8.0-lts/search_graph /usr/share/zabbix/modules/
   ```

2. Убедитесь, что у пользователя веб-сервера есть права на чтение каталога модуля (например, `chown -R www-data:www-data /usr/share/zabbix/modules/search_graph` или `apache:apache`).
3. В веб-интерфейсе Zabbix перейдите в **Administration → General → Modules** (*Администрирование → Общие → Модули*).
4. Нажмите **Scan directory** (*Сканировать каталог*).
5. Найдите в списке **Search Graphs** и нажмите **Disabled**, чтобы переключить статус на **Enabled**.

### Установка в Docker (через монтирование тома / Volume)

Если веб-интерфейс Zabbix запущен в Docker (`zabbix/zabbix-web-nginx-mysql`, `zabbix/zabbix-web-apache-mysql` и т. д.), примонтируйте том для модулей в `/usr/share/zabbix/modules` (или непосредственно каталог `search_graph` в `/usr/share/zabbix/modules/search_graph`):

**Docker Compose (`compose.yaml` / `docker-compose.yml`):**
```yaml
services:
  zabbix-web:
    volumes:
      # Примонтируйте директорию модулей:
      - zabbix-modules:/usr/share/zabbix/modules:rw

volumes:
  zabbix-modules:
```
Скопируйте папку модуля `search_graph` для вашей версии Zabbix в соответствующий каталог в `/var/lib/docker/volumes/`.

**`docker run`:**
```bash
docker run -d --name zabbix-web \
  -v /path/to/zabbix-search-graph/modules/zabbix-7.0-lts/search_graph:/usr/share/zabbix/modules/search_graph:ro \
  zabbix/zabbix-web-nginx-mysql:alpine-7.0-latest
```

После этого пересоздайте или перезапустите контейнер `zabbix-web`, откройте **Administration → General → Modules**, нажмите **Scan directory** и включите **Search Graphs**.
*(Примечание: убедитесь, что на хосте каталог доступен для чтения всем пользователям, например `chmod -R a+rX search_graph`, чтобы веб-сервер внутри контейнера мог его прочитать.)*

### Что делает модуль
- Переопределяет встроенное действие `search` (`CControllerSearch`) через `manifest.json`.
- Выполняет запрос `API::Graph()->get()` для поиска графиков узлов по подстроке (`templated => false`, `expandName => true`, `searchByAny => true`, с учётом лимита `rows_per_page`).
- Добавляет сворачиваемый блок **Graphs** на страницу результатов глобального поиска со столбцами:
  - **Graphs**: прямая ссылка на `Monitoring → Hosts → Graphs` (`action=charts.view`) с фильтром по узлу и имени графика.
  - **Host name** и **Visible name**: ссылка на настройки узла (`action=host.edit` в 7.0 LTS / `action=popup&popup=host.edit` в 8.0 LTS) для пользователей с правами на редактирование.

---

## Устаревшая установка (Zabbix 4.x)

Для Zabbix 4.x необходимо вручную отредактировать системный файл поиска:

- **Zabbix 4.0.x**: Добавьте код из файла `zabbix-v4.0.x-search-graph.php` в `/usr/share/zabbix/search.php` перед строками:
  ```php
  (new CWidget())
      ->setTitle(_('Search').':'.SPACE.$search)
      ->addItem(new CDiv($widgets))
      ->show();

  require_once dirname(__FILE__).'/include/page_footer.php';
  ```

- **Zabbix 4.2.x – 4.4.7**: Добавьте код из файла `zabbix-v4.2.x_to_v4.4.6-search-graph.php` или `zabbix-v4.4.7-search-graph.php` в `/usr/share/zabbix/app/views/search.php` перед строками:
  ```php
  (new CWidget())
      ->setTitle(_('Search').': '.$data['search'])
      ->addItem(new CDiv($widgets))
      ->show();
  ```
