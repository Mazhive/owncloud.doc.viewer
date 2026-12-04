<?php
namespace OCA\MyDocViewer\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\IRequest;

class DocumentController extends Controller {
    public function __construct($appName, IRequest $request) {
        parent::__construct($appName, $request);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function convert($fileId) {
        $id = filter_var($fileId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return new DataResponse(['error' => 'Ongeldige file-ID'], 400);
        }

        $job = null;
        try {
            $files = \OC::$server->getUserFolder()->getById($id);
            if (count($files) !== 1) {
                return new DataResponse(['error' => 'Bestand niet gevonden'], 404);
            }
            $file = $files[0];
            $ext = strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION));
            if (!in_array($ext, ['doc', 'docx', 'odt'], true)) {
                return new DataResponse(['error' => 'Alleen DOC, DOCX en ODT worden geconverteerd'], 415);
            }

            $job = sys_get_temp_dir() . '/my-doc-viewer-' . bin2hex(random_bytes(12));
            $input = $job . '/' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getName());
            $output = $job . '/output';
            $profile = $job . '/profile';
            mkdir($output, 0700, true);
            mkdir($profile, 0700, true);
            file_put_contents($input, $file->getContent());

            $command = 'timeout 120s soffice --headless --nologo --nodefault --nofirststartwizard '
                . '-env:UserInstallation=' . escapeshellarg('file://' . $profile)
                . ' --convert-to pdf --outdir ' . escapeshellarg($output)
                . ' ' . escapeshellarg($input) . ' 2>&1';
            exec($command, $lines, $exitCode);
            $pdf = $output . '/' . pathinfo($input, PATHINFO_FILENAME) . '.pdf';
            if ($exitCode !== 0 || !is_readable($pdf) || filesize($pdf) === 0) {
                throw new \RuntimeException('LibreOffice-conversie mislukt: ' . implode("\n", $lines));
            }

            $body = file_get_contents($pdf);
            $this->removeTree($job);
            $response = new DataDownloadResponse($body, 'document.pdf', 'application/pdf');
            // DataDownloadResponse defaults to attachment; this endpoint is an
            // embedded viewer and must remain inline.
            $response->addHeader('Content-Disposition', 'inline; filename="document.pdf"');
            $response->addHeader('Cache-Control', 'no-store, private');
            return $response;
        } catch (\Throwable $e) {
            if ($job !== null) {
                $this->removeTree($job);
            }
            return new DataResponse(['error' => 'Conversie mislukt: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function text($fileId) {
        $id = filter_var($fileId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return new DataResponse(['error' => 'Ongeldige file-ID'], 400);
        }

        try {
            $files = \OC::$server->getUserFolder()->getById($id);
            if (count($files) !== 1) {
                return new DataResponse(['error' => 'Bestand niet gevonden'], 404);
            }
            $file = $files[0];
            $ext = strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION));
            if (!in_array($ext, ['txt', 'md', 'markdown', 'info', 'nfo', 'diz'], true)) {
                return new DataResponse(['error' => 'Geen tekstbestand'], 415);
            }

            $response = new DataDownloadResponse(
                $file->getContent(),
                $file->getName(),
                'text/plain; charset=UTF-8'
            );
            $response->addHeader('Content-Disposition', 'inline; filename="' . rawurlencode($file->getName()) . '"');
            $response->addHeader('Cache-Control', 'no-store, private');
            return $response;
        } catch (\Throwable $e) {
            return new DataResponse(['error' => 'Tekstbestand kan niet worden geopend: ' . $e->getMessage()], 500);
        }
    }

    /** @NoAdminRequired @NoCSRFRequired */
    public function cbrInfo($fileId) {
        $job = null;
        try {
            $images = $this->extractComic($fileId, $job);
            $names = array_map(function ($image) { return $image['name']; }, $images);
            $this->removeTree($job);
            return new DataResponse(['pages' => count($names), 'names' => $names]);
        } catch (\Throwable $e) {
            if ($job) $this->removeTree($job);
            return new DataResponse(['error' => 'CBR kan niet worden geopend: ' . $e->getMessage()], 500);
        }
    }

    /** @NoAdminRequired @NoCSRFRequired */
    public function cbrPage($fileId, $page) {
        $job = null;
        try {
            $page = filter_var($page, FILTER_VALIDATE_INT);
            if ($page === false || $page < 0) throw new \RuntimeException('Ongeldig paginanummer');
            $images = $this->extractComic($fileId, $job);
            if (!isset($images[$page])) return new DataResponse(['error' => 'Pagina niet gevonden'], 404);
            $image = $images[$page];
            $body = file_get_contents($image['path']);
            $this->removeTree($job);
            $response = new DataDownloadResponse($body, $image['name'], $image['mime']);
            $response->addHeader('Content-Disposition', 'inline; filename="' . rawurlencode($image['name']) . '"');
            $response->addHeader('Cache-Control', 'no-store, private');
            return $response;
        } catch (\Throwable $e) {
            if ($job) $this->removeTree($job);
            return new DataResponse(['error' => 'CBR-pagina kan niet worden geopend: ' . $e->getMessage()], 500);
        }
    }

    private function extractComic($fileId, &$job) {
        $id = filter_var($fileId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) throw new \RuntimeException('Ongeldige file-ID');
        $files = \OC::$server->getUserFolder()->getById($id);
        if (count($files) !== 1) throw new \RuntimeException('Bestand niet gevonden');
        $file = $files[0];
        $archiveType = strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION));
        $content = null;
        if (!in_array($archiveType, ['cbr', 'cbz'], true)) {
            // Some uploads lose or alter the extension. Detect the archive
            // from its signature as a safe fallback.
            $content = $file->getContent();
            if (substr($content, 0, 7) === "Rar!\x1a\x07") $archiveType = 'cbr';
            elseif (substr($content, 0, 2) === 'PK') $archiveType = 'cbz';
            else throw new \RuntimeException('Alleen CBR (RAR) en CBZ (ZIP) worden ondersteund; ontvangen: ' . $file->getName());
        }
        if ($file->getSize() > 200 * 1024 * 1024) throw new \RuntimeException('CBR-bestand is groter dan 200 MB');

        $job = sys_get_temp_dir() . '/my-doc-viewer-cbr-' . bin2hex(random_bytes(12));
        $input = $job . '/archive.' . $archiveType;
        $output = $job . '/images';
        mkdir($output, 0700, true);
        file_put_contents($input, $content === null ? $file->getContent() : $content);
        // Prefer unar/unrar: older p7zip 16.x cannot extract several RAR
        // compression methods used by CBR files.
        $probe = [];
        if ($archiveType === 'cbz') {
            $zip = new \ZipArchive();
            if ($zip->open($input) !== true) throw new \RuntimeException('ZIP-archief kan niet worden geopend');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || substr($name, -1) === '/') continue;
                $safeName = str_replace('\\', '/', $name);
                if (strpos($safeName, '../') !== false || strpos($safeName, '/') === 0) continue;
                $target = $output . '/' . basename($safeName);
                $data = $zip->getFromIndex($i);
                if ($data !== false) file_put_contents($target, $data);
            }
            $zip->close();
        } else {
            exec('command -v unar 2>/dev/null', $probe, $probeCode);
            if ($probeCode === 0 && !empty($probe[0])) {
                $command = 'timeout 120s ' . escapeshellarg(trim($probe[0])) .
                    ' -force-overwrite -output-directory ' . escapeshellarg($output) . ' ' . escapeshellarg($input) . ' 2>&1';
            } else {
                $probe = [];
                exec('command -v unrar 2>/dev/null', $probe, $probeCode);
                if ($probeCode !== 0 || empty($probe[0])) throw new \RuntimeException('Voor CBR is unar of een moderne unrar nodig; 7z 16.02 ondersteunt deze RAR-compressie niet');
                $command = 'timeout 120s ' . escapeshellarg(trim($probe[0])) .
                    ' x -y -inul -o+ ' . escapeshellarg($input) . ' ' . escapeshellarg($output . '/') . ' 2>&1';
            }
            exec($command, $lines, $exitCode);
            if ($exitCode !== 0) throw new \RuntimeException('RAR-uitpakken mislukt: ' . implode("\n", $lines));
        }

        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
        $images = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($output, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if (!$item->isFile()) continue;
            $ext = strtolower($item->getExtension());
            if (isset($allowed[$ext]) && $item->getSize() > 0) $images[] = ['path' => $item->getPathname(), 'name' => $item->getFilename(), 'mime' => $allowed[$ext]];
            if (count($images) > 500) throw new \RuntimeException('CBR bevat meer dan 500 afbeeldingen');
        }
        usort($images, function ($a, $b) { return strnatcasecmp($a['name'], $b['name']); });
        if (!$images) throw new \RuntimeException('Geen ondersteunde afbeeldingen in CBR gevonden');
        return $images;
    }

    /** @NoAdminRequired @NoCSRFRequired */
    public function epubInfo($fileId) {
        try {
            $chapters = $this->getEpubChapters($fileId, $job);
            $this->removeTree($job);
            return new DataResponse(['pages' => count($chapters), 'names' => array_column($chapters, 'title')]);
        } catch (\Throwable $e) {
            if (!empty($job)) $this->removeTree($job);
            return new DataResponse(['error' => 'EPUB kan niet worden geopend: ' . $e->getMessage()], 500);
        }
    }

    /** @NoAdminRequired @NoCSRFRequired */
    public function epubPage($fileId, $page) {
        try {
            $page = filter_var($page, FILTER_VALIDATE_INT);
            $chapters = $this->getEpubChapters($fileId, $job);
            if ($page === false || $page < 0 || !isset($chapters[$page])) throw new \RuntimeException('Hoofdstuk niet gevonden');
            $html = $chapters[$page]['html'];
            $dom = new \DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
            foreach (['script', 'noscript', 'iframe', 'object', 'embed'] as $tag) {
                foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) $node->parentNode->removeChild($node);
            }
            $this->prepareEpubHtml($dom, $chapters[$page]['path'], $job . '/book.epub');
            $body = $dom->getElementsByTagName('body')->item(0);
            $output = '';
            if ($body) foreach ($body->childNodes as $node) $output .= $dom->saveHTML($node);
            $this->removeTree($job);
            $response = new DataDownloadResponse($output, 'chapter.html', 'text/html; charset=UTF-8');
            $response->addHeader('Content-Disposition', 'inline; filename="chapter.html"');
            $response->addHeader('Content-Security-Policy', "default-src 'none'; img-src data:; style-src 'unsafe-inline';");
            return $response;
        } catch (\Throwable $e) {
            if (!empty($job)) $this->removeTree($job);
            return new DataResponse(['error' => 'EPUB-hoofdstuk kan niet worden geopend: ' . $e->getMessage()], 500);
        }
    }

    /** @NoAdminRequired @NoCSRFRequired */
    public function epubFile($fileId) {
        try {
            $id = filter_var($fileId, FILTER_VALIDATE_INT);
            $files = \OC::$server->getUserFolder()->getById($id);
            if (count($files) !== 1) return new DataResponse(['error' => 'Bestand niet gevonden'], 404);
            $file = $files[0];
            if (strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION)) !== 'epub') return new DataResponse(['error' => 'Geen EPUB-bestand'], 415);
            $response = new DataDownloadResponse($file->getContent(), $file->getName(), 'application/epub+zip');
            $response->addHeader('Content-Disposition', 'inline; filename="book.epub"');
            $response->addHeader('Cache-Control', 'no-store, private');
            return $response;
        } catch (\Throwable $e) {
            return new DataResponse(['error' => 'EPUB kan niet worden gelezen: ' . $e->getMessage()], 500);
        }
    }

    private function getEpubChapters($fileId, &$job) {
        $id = filter_var($fileId, FILTER_VALIDATE_INT);
        $files = \OC::$server->getUserFolder()->getById($id);
        if (count($files) !== 1) throw new \RuntimeException('Bestand niet gevonden');
        $file = $files[0];
        if (strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION)) !== 'epub') throw new \RuntimeException('Geen EPUB-bestand');
        if ($file->getSize() > 200 * 1024 * 1024) throw new \RuntimeException('EPUB is groter dan 200 MB');
        $job = sys_get_temp_dir() . '/my-doc-viewer-epub-' . bin2hex(random_bytes(12));
        mkdir($job, 0700, true);
        $zip = new \ZipArchive();
        $input = $job . '/book.epub';
        file_put_contents($input, $file->getContent());
        if ($zip->open($input) !== true) throw new \RuntimeException('EPUB-archief is ongeldig');
        $container = $zip->getFromName('META-INF/container.xml');
        $xml = @simplexml_load_string($container);
        $root = $xml ? (string)$xml->rootfiles->rootfile['full-path'] : '';
        if (!$root) throw new \RuntimeException('EPUB OPF ontbreekt');
        $opf = @simplexml_load_string($zip->getFromName($root));
        if (!$opf) throw new \RuntimeException('EPUB OPF kan niet worden gelezen');
        $opf->registerXPathNamespace('o', 'http://www.idpf.org/2007/opf');
        $manifest = [];
        foreach ($opf->xpath('//o:manifest/o:item') as $item) $manifest[(string)$item['id']] = (string)$item['href'];
        $chapters = [];
        $base = dirname($root);
        foreach ($opf->xpath('//o:spine/o:itemref') as $ref) {
            $href = $manifest[(string)$ref['idref']] ?? '';
            if (!$href) continue;
            $path = ($base === '.' ? '' : $base . '/') . rawurldecode($href);
            $html = $zip->getFromName($path);
            if ($html !== false) $chapters[] = ['title' => basename($path), 'path' => $path, 'html' => $html];
        }
        $zip->close();
        if (!$chapters) throw new \RuntimeException('EPUB bevat geen leesbare hoofdstukken');
        return $chapters;
    }

    private function prepareEpubHtml($dom, $chapterPath, $epubPath) {
        $zip = new \ZipArchive();
        if ($zip->open($epubPath) !== true) return;
        foreach (iterator_to_array($dom->getElementsByTagName('*')) as $node) {
            if (!$node->hasAttributes()) continue;
            foreach (iterator_to_array($node->attributes) as $attribute) {
                if (stripos($attribute->name, 'on') === 0) $node->removeAttribute($attribute->name);
            }
        }
        foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
            $asset = $this->epubRelativePath($chapterPath, $image->getAttribute('src'));
            $data = $zip->getFromName($asset);
            if ($data === false) { $image->parentNode->removeChild($image); continue; }
            $ext = strtolower(pathinfo($asset, PATHINFO_EXTENSION));
            $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream';
            $image->setAttribute('src', 'data:' . $mime . ';base64,' . base64_encode($data));
        }
        foreach (iterator_to_array($dom->getElementsByTagName('p')) as $paragraph) {
            if (trim($paragraph->textContent) === '' && !$paragraph->getElementsByTagName('img')->length) {
                $paragraph->parentNode->removeChild($paragraph);
            }
        }
        foreach (iterator_to_array($dom->getElementsByTagName('link')) as $link) {
            if (strtolower($link->getAttribute('rel')) !== 'stylesheet') continue;
            $css = $zip->getFromName($this->epubRelativePath($chapterPath, $link->getAttribute('href')));
            if ($css === false) { $link->parentNode->removeChild($link); continue; }
            $style = $dom->createElement('style');
            $style->appendChild($dom->createTextNode($css));
            $link->parentNode->replaceChild($style, $link);
        }
        $zip->close();
    }

    private function epubRelativePath($from, $relative) {
        $relative = rawurldecode(explode('#', $relative, 2)[0]);
        $parts = explode('/', dirname($from) . '/' . $relative);
        $result = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') continue;
            if ($part === '..') array_pop($result); else $result[] = $part;
        }
        return implode('/', $result);
    }

    private function removeTree($path) {
        if (!is_dir($path)) return;
        foreach (scandir($path) as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $item = $path . '/' . $entry;
            is_dir($item) ? $this->removeTree($item) : @unlink($item);
        }
        @rmdir($path);
    }
}
