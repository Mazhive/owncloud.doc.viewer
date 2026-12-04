<?php
namespace OCA\MyDocViewer\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;

class PageController extends Controller {
    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function index() {
        return new TemplateResponse('my_doc_viewer', 'document', ['fileId' => '', 'fileName' => '']);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function document($fileId) {
        return new TemplateResponse('my_doc_viewer', 'document', ['fileId' => (string)$fileId, 'fileName' => '']);
    }
}
