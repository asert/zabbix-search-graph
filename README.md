# zabbix-search-graph

[English](README.md) | [Українська](README.uk.md) | [Русский](README.ru.md)

Adds **graph name search** to Zabbix global search (`Monitoring` / Global Search bar).

By default, Zabbix global search only searches across Hosts, Host groups, Templates, and Template groups — it does not search individual graph names. This project provides native frontend modules for modern Zabbix versions (**7.0 LTS** and **8.0 LTS**) as well as legacy patches for Zabbix **4.x**.

## Supported Versions

| Zabbix Version | Method | Directory / File |
| :--- | :--- | :--- |
| **Zabbix 8.0 LTS** | Frontend Module | `modules/zabbix-8.0-lts/search_graph/` |
| **Zabbix 7.0 LTS** | Frontend Module | `modules/zabbix-7.0-lts/search_graph/` |
| **Zabbix 4.4.7** | Core file patch | `zabbix-v4.4.7-search-graph.php` |
| **Zabbix 4.2.x – 4.4.6** | Core file patch | `zabbix-v4.2.x_to_v4.4.6-search-graph.php` |
| **Zabbix 4.0.x** | Core file patch | `zabbix-v4.0.x-search-graph.php` |

---

## Installation (Zabbix 7.0 LTS & 8.0 LTS — Frontend Module)

Using a frontend module **does not modify any Zabbix core files** and survives package updates.

1. Copy the `search_graph` folder for your Zabbix version into the Zabbix frontend `modules/` directory (usually `/usr/share/zabbix/modules/` or `/usr/share/zabbix/ui/modules/`):

   **For Zabbix 7.0 LTS:**
   ```bash
   cp -r modules/zabbix-7.0-lts/search_graph /usr/share/zabbix/modules/
   ```

   **For Zabbix 8.0 LTS:**
   ```bash
   cp -r modules/zabbix-8.0-lts/search_graph /usr/share/zabbix/modules/
   ```

2. Ensure the web server user has read permissions on the module directory (e.g., `chown -R www-data:www-data /usr/share/zabbix/modules/search_graph` or `apache:apache`).
3. In the Zabbix web UI, go to **Administration → General → Modules**.
4. Click **Scan directory**.
5. Find **Search Graphs** in the list and click **Disabled** to change its status to **Enabled**.

### Docker Installation (via Mounted Volume)

If you run Zabbix frontend in Docker (`zabbix/zabbix-web-nginx-mysql`, `zabbix/zabbix-web-apache-mysql`, etc.), mount a volume for modules into `/usr/share/zabbix/modules` (or mount the `search_graph` directory directly into `/usr/share/zabbix/modules/search_graph`):

**Docker Compose (`compose.yaml` / `docker-compose.yml`):**
```yaml
services:
  zabbix-web:
    volumes:
      # Mount the modules directory:
      - zabbix-modules:/usr/share/zabbix/modules:rw

volumes:
  zabbix-modules:
```
Copy the `search_graph` folder for your Zabbix version into the corresponding directory in `/var/lib/docker/volumes/`.

**`docker run`:**
```bash
docker run -d --name zabbix-web \
  -v /path/to/zabbix-search-graph/modules/zabbix-7.0-lts/search_graph:/usr/share/zabbix/modules/search_graph:ro \
  zabbix/zabbix-web-nginx-mysql:alpine-7.0-latest
```

Then recreate or restart the `zabbix-web` container, open **Administration → General → Modules**, click **Scan directory**, and enable **Search Graphs**.
*(Note: make sure the mounted directory on the host has read permissions for all users, e.g., `chmod -R a+rX search_graph`, so the container's web server user can read it.)*

### What the Module Does
- Overrides the built-in `search` action (`CControllerSearch`) via `manifest.json`.
- Queries `API::Graph()->get()` for non-templated graphs matching the search string (`expandName => true`, `searchByAny => true`, respecting the user's `rows_per_page` limit).
- Displays a collapsible **Graphs** section on the Global Search results page with:
  - **Graphs**: direct link to `Monitoring → Hosts → Graphs` (`action=charts.view`) filtered by the host and graph name.
  - **Host name** & **Visible name**: link to host configuration (`action=host.edit` in 7.0 LTS / `action=popup&popup=host.edit` in 8.0 LTS) for users with edit permissions.

---

## Legacy Installation (Zabbix 4.x)

For Zabbix 4.x, you need to manually edit the core search file:

- **Zabbix 4.0.x**: Add the code from `zabbix-v4.0.x-search-graph.php` to `/usr/share/zabbix/search.php` before:
  ```php
  (new CWidget())
      ->setTitle(_('Search').':'.SPACE.$search)
      ->addItem(new CDiv($widgets))
      ->show();

  require_once dirname(__FILE__).'/include/page_footer.php';
  ```

- **Zabbix 4.2.x – 4.4.7**: Add the code from `zabbix-v4.2.x_to_v4.4.6-search-graph.php` or `zabbix-v4.4.7-search-graph.php` to `/usr/share/zabbix/app/views/search.php` before:
  ```php
  (new CWidget())
      ->setTitle(_('Search').': '.$data['search'])
      ->addItem(new CDiv($widgets))
      ->show();
  ```
