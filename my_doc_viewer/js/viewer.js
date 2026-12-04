// My Doc Viewer - DOC/DOCX/ODT worden server-side naar PDF geconverteerd.
// Belangrijk: Geen automatische download, origineel bestand blijft ongewijzigd

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    const viewerContainer = document.getElementById('viewer-container');
    const loadingStatus = document.getElementById('loading-status');
    const contentArea = document.getElementById('content-area');
    const errorStatus = document.getElementById('error-status');
    const backLink = viewerContainer.querySelector('.back-link') || 
                     (function() {
                         const a = document.createElement('a');
                         a.href = '/';
                         a.textContent = 'Terug naar bestanden';
                         a.className = 'back-link';
                         viewerContainer.insertBefore(a, loadingStatus);
                         return a;
                     })();

    // Bestandsgegevens
    let currentFileId = null;
    let currentFileName = null;
    let currentFileType = null;

    // Bepaal bestands-type op basis van extensie
    function getFileType(fileName) {
        if (!fileName) return 'txt';
        const extensie = fileName.split('.').pop().toLowerCase();
        const typeMap = {
            'pdf': 'pdf',
            'txt': 'txt', 
            'text': 'txt',
            'md': 'markdown',
            'inf': 'info',
            'info': 'info',
            'me': 'text',
            'epub': 'epub',
            'doc': 'office',
            'docx': 'office',
            'odt': 'office'
        };
        return typeMap[extensie] || 'txt';
    }

    // Toon laadstatus
    function toonLaden() {
        loadingStatus.style.display = 'block';
        errorStatus.style.display = 'none';
        contentArea.style.display = 'none';
    }

    // Toon tekstinhoud
    function toonTekst(tekst, bestandsNaam) {
        toonLaden();
        contentArea.innerHTML = '';
        
        // Bescherm tegen XSS: toon tekst als raw text, niet als HTML
        const tekstDiv = document.createElement('div');
        tekstDiv.style.whiteSpace = 'pre-wrap';
        tekstDiv.textContent = tekst;
        contentArea.appendChild(tekstDiv);
        
        contentArea.style.display = 'block';
    }

    // Toon foutmelding
    function toonFout(bericht) {
        toonLaden();
        errorStatus.style.display = 'block';
        contentArea.style.display = 'none';
        errorStatus.querySelector('p').textContent = bericht || 'Onbekende fout';
    }

    function toonPdf(fileId) {
        // Do not embed the PDF in an iframe. Some browsers reject an ownCloud
        // PDF response because of X-Frame-Options/CSP, even on localhost.
        // Navigating directly still renders the PDF inline and never downloads
        // the original DOC/DOCX file.
        window.location.href = OC.generateUrl(
            '/apps/my_doc_viewer/convert/' + encodeURIComponent(fileId)
        );
    }

    // Haal bestand op van ownCloud
    // Gebruikt ownCloud's standaard bestandsweergave mechanismen
    async function laadBestand(fileId, bestandsNaam, bestandsType) {
        currentFileId = fileId;
        currentFileName = bestandsNaam;
        currentFileType = bestandsType;
        
        toonLaden();
        
        if (bestandsType === 'office') {
            toonPdf(fileId);
            return;
        }

        // Prototypeweergave voor overige bestandstypen.
        // In een vollwaardige implementatie zou hier de ownCloud API worden gebruikt
        // om het bestand daadwerkelijk op te halen en te renderen.
        
        // Simuleer laadtijd en toon een placeholderscherm
        setTimeout(() => {
            // Controleer of het om een ondersteund formaat gaat
            if (bestandsType === 'txt') {
                // Toon voorbeeldtekst voor TXT bestanden
                toonTekst(
                    `Bestand: ${bestandsNaam}\n\n` +
                    `Bestands-type: Tekstbestand (TXT)\n\n` +
                    `Deze functie toont de inhoud van eigenCloud-bestanden in de browser.\n` +
                    `- Bestand wordt gereageerd via ownCloud API\n` +
                    `- Automatische download wordt niet gestart\n` +
                    `- Origineel bestand blijft ongewijzigd in ownCloud\n\n` +
                    `(De volledige documentweergave wordt geïmplementeerd in latere fasen)`,
                    bestandsNaam
                );
            } else if (bestandsType === 'pdf') {
                toonFout(
                    'PDF-weergave is in Fase 3 van plan, maar vereist PDF.js integratie.\n' +
                    'Dit bestandstype wordt supported in de projectroadmap voor latere fasen.'
                );
            } else {
                toonFout(
                    `Bestands-type "${bestandsType}" wordt ondersteund in Fase 3-ontwikkeling.\n` +
                    'Momentane weergave: basis-informatie over het bestand.'
                );
            }
        }, 1500);
    }

    // Initialiseer de viewer met eventuele gegevens uit de data-attributes
    const initFileId = viewerContainer.dataset.fileId;
    const initFileName = viewerContainer.dataset.fileName;
    // Deze route wordt uitsluitend aangeroepen voor een geselecteerd document.
    // De bestandsnaam is niet altijd beschikbaar in de ownCloud action-context;
    // de server valideert de extensie alsnog voordat er geconverteerd wordt.
    const initFileType = viewerContainer.dataset.fileType ||
        (initFileId ? 'office' : getFileType(viewerContainer.dataset.fileName));
    
    if (initFileId) {
        laadBestand(initFileId, initFileName, initFileType);
    } else {
        // Geen specifiek bestand geselecteerd - toon instructies
        toonLaden();
        contentArea.innerHTML = `
            <div style="padding: 20px; text-align: center; color: #666;">
                <h3>Bestand openen</h3>
                <p>Selecteer een document in ownCloud en kies 'Openen in My Doc Viewer'.</p>
                <p>Ondersteunde formaten in deze fase: TXT</p>
            </div>
        `;
        contentArea.style.display = 'block';
        loadingStatus.style.display = 'none';
    }
});
