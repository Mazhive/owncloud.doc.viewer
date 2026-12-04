# My Doc Viewer for ownCloud

Browser viewer app for ownCloud.

## ownCloud compatibility

Tested with **ownCloud Server 10.16.8**. The app declares ownCloud **10.15.0** as its minimum version.

## Features

- DOC, DOCX and ODT through LibreOffice conversion
- EPUB with formatting, images and page navigation
- CBR and CBZ comic archives
- TXT, DIZ, INFO, NFO and Markdown files

## Installation

Extract `my_doc_viewer-0.1.15.zip` into the ownCloud `apps/` directory so that
`apps/my_doc_viewer/appinfo/info.xml` exists. Then enable it with:

```bash
chown -R www-data:www-data ../apps/my_doc_viewer/
sudo -u www-data php occ app:enable my_doc_viewer
```

Author: Peter v. Voorn, assisted by AI.
