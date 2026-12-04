<?php
// Load the Files-app integration so Office files can be opened through the
// viewer instead of the Files app's default download action.
\OCP\Util::addScript('my_doc_viewer', 'vendor/jszip.min');
\OCP\Util::addScript('my_doc_viewer', 'vendor/epub.min');
\OCP\Util::addScript('my_doc_viewer', 'files');
\OCP\Util::addStyle('my_doc_viewer', 'files');
