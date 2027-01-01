<?php
/**
 * Dynamic, per-(country,category) checklist PDF -- the "Download X
 * Checklist (PDF)" button on includes/visa-content/country-visa-page.php.
 * Reuses the same validated lookup as visa-category-page.php (no fake
 * data, no cross-category leakage: the SQL join is keyed on the exact
 * country_visa_pages row these two slugs resolve to) and the project's
 * existing vendored FPDF library (see b2b-invoice-pdf.php for the same
 * pattern), rather than adding a second PDF toolchain.
 *
 * Visual design follows the approved "Premium PDF Checklist Generator"
 * reference (burgundy/gold brand identity, document-hero banner,
 * application-details panel, numbered document cards, key-information
 * table, legal footer on every page). Every field shown is either a
 * real column from country_visa_pages/visa_documents/visa_fees, or a
 * short boilerplate sentence built deterministically from those real
 * fields -- nothing here is invented per-country/per-category prose.
 */
require_once __DIR__ . '/includes/visa-content-db.php';

$countrySlug = trim((string) ($_GET['country'] ?? ''), '/');
$categorySlug = trim((string) ($_GET['category'] ?? ''), '/');

if (!preg_match('#^[a-z0-9-]+$#', $countrySlug) || !preg_match('#^[a-z0-9-]+$#', $categorySlug)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

$pdo = visa_content_db();

$stmt = $pdo->prepare("SELECT cvp.*, c.name AS country_name, c.slug AS country_slug,
        vc.name AS category_name, vc.slug AS category_slug
    FROM country_visa_pages cvp
    JOIN countries c ON c.id = cvp.country_id
    JOIN visa_categories vc ON vc.id = cvp.visa_category_id
    WHERE c.slug = ? AND vc.slug = ? AND c.is_active = 1 AND cvp.status = 'published'");
$stmt->execute([$countrySlug, $categorySlug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

$countryName = $page['country_name'];
$categoryName = $page['category_name'];
$titleBase = "{$countryName} {$categoryName}";

$docsStmt = $pdo->prepare('SELECT * FROM visa_documents WHERE country_visa_page_id = ? ORDER BY category, sort_order');
$docsStmt->execute([$page['id']]);
$allDocs = $docsStmt->fetchAll(PDO::FETCH_ASSOC);
$documentsByCategory = [];
foreach ($allDocs as $d) {
    $documentsByCategory[$d['category']][] = $d;
}
$docCategoryOrder = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];
$requirementLevelLabels = ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'];
$requirementLevelNote = [
    'mandatory' => 'This document is mandatory for all ' . $categoryName . ' applicants.',
    'conditional' => 'Required if applicable to your specific profile or circumstances.',
    'recommended' => 'Recommended to strengthen your application; not strictly mandatory.',
];

/* Original/Copy + copy-count label -- real per-document data only;
   returns null (no second badge) when it hasn't been researched yet. */
function visa_pdf_copy_requirement_label(array $doc): ?string
{
    $copyReq = $doc['copy_requirement'] ?? null;
    $count = $doc['number_of_copies'] ?? null;
    if ($copyReq === null && $count === null) {
        return null;
    }
    if ($copyReq === 'original') {
        return 'Original';
    }
    $count = (int) $count;
    if ($count > 0) {
        return $count . ' ' . ($count === 1 ? 'Copy' : 'Copies');
    }
    return $copyReq === 'copy' ? 'Copy' : null;
}

$feesStmt = $pdo->prepare('SELECT * FROM visa_fees WHERE country_visa_page_id = ? ORDER BY sort_order');
$feesStmt->execute([$page['id']]);
$fees = $feesStmt->fetchAll(PDO::FETCH_ASSOC);
$serviceFees = array_values(array_filter($fees, function ($f) { return (int) $f['is_government'] === 0; }));

// Short, genuinely-sourced excerpt for the Important Notice panel: the
// first real sentence of the researched eligibility copy, not invented
// per-category prose. Falls back to a generic verification reminder
// (built only from real fields: category + authority) when no
// eligibility copy exists yet for this record.
function visa_pdf_eligibility_excerpt(string $eligibilityHtml, string $categoryName, string $authorityName): string
{
    $fallback = 'Eligibility and requirements for ' . $categoryName . ' are set by ' . $authorityName . ' and can change without notice -- confirm current conditions directly with them before applying or travelling.';
    // Only the first <p>...</p> -- the real, researched overview sentence
    // this field always opens with -- never the later headings/bullet
    // lists that follow it in the same eligibility_html field.
    if (!preg_match('/<p[^>]*>(.*?)<\/p>\s*(.*)/is', $eligibilityHtml, $m)) {
        return $fallback;
    }
    $text = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES));
    $text = preg_replace('/\s+/', ' ', $text);
    if ($text === '') {
        return $fallback;
    }
    // Some records open with a colon-terminated lead-in ("...who:")
    // immediately followed by a <ul>/<ol> -- still real, researched
    // content, just split across two tags. Pull in the first list item
    // so the excerpt reads as one complete sentence rather than cutting
    // off mid-thought.
    if (substr($text, -1) === ':' && preg_match('/<(?:ul|ol)[^>]*>\s*<li[^>]*>(.*?)<\/li>/is', $m[2], $lm)) {
        $firstItem = trim(html_entity_decode(strip_tags($lm[1]), ENT_QUOTES));
        $firstItem = preg_replace('/\s+/', ' ', $firstItem);
        if ($firstItem !== '') {
            $text .= ' ' . $firstItem . '.';
        }
    }
    return mb_strimwidth($text, 0, 300, '...');
}

function pdf_safe(?string $text): string
{
    return iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $text) ?: (string) $text;
}

require_once __DIR__ . '/includes/lib/fpdf.php';

class VisaChecklistPdf extends FPDF
{
    public $docTitle = '';
    public $logoPath = '';

    // ---- Brand palette (approved hex values, matching the live site) ----
    const BURGUNDY = [128, 0, 32];
    const GOLD = [212, 165, 44];
    const CREAM = [255, 248, 230];
    const CHARCOAL = [34, 34, 34];
    const WHITE = [255, 255, 255];
    const BORDER = [229, 229, 229];
    const MUTED = [107, 95, 99];

    const MARGIN = 12;
    const CONTENT_W = 186; // 210 - 2*12

    function Header()
    {
        if ($this->logoPath && is_file($this->logoPath)) {
            // Approved horizontal logo, embedded unmodified (no stretch):
            // fixed height, width follows the file's own aspect ratio.
            $logoH = 11;
            $logoW = $logoH * (507 / 160);
            $this->Image($this->logoPath, self::MARGIN, 9, $logoW, $logoH, 'PNG');
        }

        // "DOCUMENT CHECKLIST" pill, top-right.
        $this->SetFont('Arial', 'B', 9);
        $pillLabel = 'DOCUMENT CHECKLIST';
        $pillW = $this->GetStringWidth($pillLabel) + 10;
        $pillX = 210 - self::MARGIN - $pillW;
        $this->SetFillColor(...self::BURGUNDY);
        $this->RoundedRect($pillX, 9, $pillW, 7, 3.5, 'F');
        $this->SetTextColor(...self::WHITE);
        $this->SetXY($pillX, 9);
        $this->Cell($pillW, 7, pdf_safe($pillLabel), 0, 0, 'C');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(...self::MUTED);
        $this->SetXY($pillX - 20, 17.5);
        $this->Cell($pillW + 20, 5, 'visaagency.in', 0, 0, 'R');

        $this->SetDrawColor(...self::GOLD);
        $this->SetLineWidth(0.6);
        $this->Line(self::MARGIN, 25, 210 - self::MARGIN, 25);
        $this->SetY(30);
        $this->SetTextColor(...self::CHARCOAL);
    }

    function Footer()
    {
        $barH = 22;
        $barY = 297 - $barH;
        $this->SetFillColor(...self::BURGUNDY);
        $this->Rect(0, $barY, 210, $barH, 'F');
        $this->SetDrawColor(...self::GOLD);
        $this->SetLineWidth(0.9);
        $this->Line(0, $barY, 210, $barY);

        $this->SetTextColor(...self::WHITE);
        $colW = (210 - 2 * self::MARGIN) / 2;

        $this->SetXY(self::MARGIN, $barY + 3.5);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(32, 4, 'LEGAL COMPANY NAME', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->Cell($colW - 32, 4, pdf_safe('VisaAgency.in (A unit of Tripgation Private Limited)'), 0, 0);

        $this->SetXY(self::MARGIN, $barY + 8.5);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(18, 4, 'CIN', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->Cell($colW - 18, 4, 'U63030UP2020PTC128661', 0, 0);

        $this->SetXY(self::MARGIN + $colW, $barY + 8.5);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(20, 4, 'SUPPORT', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->Cell($colW - 20, 4, '+917844819819', 0, 0);

        $this->SetXY(self::MARGIN, $barY + 13.5);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(18, 4, 'EMAIL', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->Cell($colW - 18, 4, 'info@tripgation.com', 0, 0);

        $this->SetXY(self::MARGIN + $colW, $barY + 13.5);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(20, 4, 'WEBSITE', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->Cell($colW - 20, 4, 'visaagency.in', 0, 0);

        $this->SetXY(self::MARGIN, $barY + 18);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(235, 220, 200);
        $this->Cell($colW, 4, 'General guidance only - Not legal or immigration advice', 0, 0);
        $this->SetFont('Arial', '', 7.5);
        $this->SetTextColor(...self::WHITE);
        $this->Cell($colW, 4, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
    }

    // ---- Drawing primitives (pure geometry, not content) ----

    function RoundedRect($x, $y, $w, $h, $r, $style = 'F')
    {
        $k = $this->k;
        $hp = $this->h;
        $op = ($style === 'F') ? 'f' : (($style === 'D') ? 'S' : 'B');
        $arc = 4 / 3 * (sqrt(2) - 1);

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_pdfArc($xc + $r * $arc, $yc - $r, $xc + $r, $yc - $r * $arc, $xc + $r, $yc);
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_pdfArc($xc + $r, $yc + $r * $arc, $xc + $r * $arc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_pdfArc($xc - $r * $arc, $yc + $r, $xc - $r, $yc + $r * $arc, $xc - $r, $yc);
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_pdfArc($xc - $r, $yc - $r * $arc, $xc - $r * $arc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _pdfArc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $k = $this->k;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $k, ($h - $y1) * $k, $x2 * $k, ($h - $y2) * $k, $x3 * $k, ($h - $y3) * $k));
    }

    function FitText($text, $maxW, $startSize, $minSize, $style = 'B')
    {
        $size = $startSize;
        $this->SetFont('Arial', $style, $size);
        while ($size > $minSize && $this->GetStringWidth($text) > $maxW) {
            $size -= 0.5;
            $this->SetFont('Arial', $style, $size);
        }
        return $size;
    }

    // Predicts how many lines MultiCell() will wrap $text into at width
    // $w, using the same greedy word-wrap MultiCell itself performs --
    // so a panel/row's height can be sized correctly before it is drawn,
    // instead of guessing from the string's total (unwrapped) width.
    function CountWrappedLines($text, $w)
    {
        $words = preg_split('/\s+/', trim((string) $text));
        $words = array_filter($words, function ($w) { return $w !== ''; });
        if (!$words) {
            return 1;
        }
        $spaceW = $this->GetStringWidth(' ');
        $lines = 1;
        $lineW = 0;
        foreach ($words as $word) {
            $wordW = $this->GetStringWidth($word);
            if ($lineW > 0 && $lineW + $spaceW + $wordW > $w) {
                $lines++;
                $lineW = $wordW;
            } else {
                $lineW += ($lineW > 0 ? $spaceW : 0) + $wordW;
            }
        }
        return $lines;
    }

    function Pill($x, $y, $label, $bg, $fg)
    {
        $this->SetFont('Arial', 'B', 7.5);
        $w = $this->GetStringWidth($label) + 8;
        $this->SetFillColor(...$bg);
        $this->RoundedRect($x, $y, $w, 6, 3, 'F');
        $this->SetTextColor(...$fg);
        $this->SetXY($x, $y);
        $this->Cell($w, 6, pdf_safe($label), 0, 0, 'C');
        return $w;
    }

    // ---- Content blocks ----

    function SectionHeading($title, $meta = '')
    {
        if ($this->GetY() > 250) {
            $this->AddPage();
        }
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 13);
        $this->SetTextColor(...self::BURGUNDY);
        $this->Cell(130, 8, pdf_safe($title), 0, 0);
        if ($meta !== '') {
            $this->SetFont('Arial', '', 8.5);
            $this->SetTextColor(...self::MUTED);
            $this->Cell(self::CONTENT_W - 130, 8, pdf_safe($meta), 0, 1, 'R');
        } else {
            $this->Ln(8);
        }
        $this->SetDrawColor(...self::GOLD);
        $this->SetLineWidth(0.6);
        $this->Line(self::MARGIN, $this->GetY(), self::MARGIN + 22, $this->GetY());
        $this->Ln(4);
        $this->SetTextColor(...self::CHARCOAL);
    }

    function DetailCell($x, $y, $w, $label, $value)
    {
        $this->SetXY($x, $y);
        $this->SetFont('Arial', 'B', 7.5);
        $this->SetTextColor(...self::MUTED);
        $this->Cell($w, 4, pdf_safe(strtoupper($label)), 0, 2);
        $this->SetX($x);
        $this->SetFont('Arial', 'B', 9.5);
        $this->SetTextColor(...self::CHARCOAL);
        $this->MultiCell($w, 4.6, pdf_safe($value), 0, 'L');
    }

    function DetailCellHeight($w, $value)
    {
        $this->SetFont('Arial', 'B', 9.5);
        $lines = $this->CountWrappedLines(pdf_safe($value), $w);
        return 4 + $lines * 4.6;
    }
}

$pdf = new VisaChecklistPdf();
$pdf->logoPath = __DIR__ . '/assets/img/logo/visaagency-logo-light.png';
$pdf->docTitle = $titleBase . ' - Document Checklist';
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(true, 28);
$pdf->AddPage();
$pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);

// ---- Document hero (page 1 only -- the running Header() above keeps
// the compact brand bar on every subsequent page instead). ----
$heroY = $pdf->GetY();
$heroH = 40;
$pdf->SetFillColor(...VisaChecklistPdf::BURGUNDY);
$pdf->RoundedRect(VisaChecklistPdf::MARGIN, $heroY, VisaChecklistPdf::CONTENT_W, $heroH, 4, 'F');
$pdf->SetFillColor(...VisaChecklistPdf::GOLD);
$pdf->Rect(VisaChecklistPdf::MARGIN, $heroY + 4, 1.6, $heroH - 8, 'F');

$profileBoxW = 54;
$textAreaW = VisaChecklistPdf::CONTENT_W - $profileBoxW - 16;

$pdf->FitText($countryName, $textAreaW, 22, 14, 'B');
$pdf->SetTextColor(...VisaChecklistPdf::WHITE);
$pdf->SetXY(VisaChecklistPdf::MARGIN + 8, $heroY + 6);
$pdf->Cell($textAreaW, 9, pdf_safe($countryName), 0, 2);

$pdf->SetFont('Arial', 'B', 11.5);
$pdf->SetTextColor(...VisaChecklistPdf::GOLD);
$pdf->SetX(VisaChecklistPdf::MARGIN + 8);
$pdf->Cell($textAreaW, 6, pdf_safe(strtoupper($categoryName)), 0, 2);

$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(235, 225, 230);
$pdf->SetX(VisaChecklistPdf::MARGIN + 8);
$pdf->Cell($textAreaW, 4.5, 'Document Checklist', 0, 2);

$lede = 'Checklist information for Indian passport holders applying from India. Review the listed conditions and verify current entry requirements with the relevant authority.';
$pdf->SetFont('Arial', '', 7.8);
$pdf->SetTextColor(230, 215, 220);
$pdf->SetXY(VisaChecklistPdf::MARGIN + 8, $heroY + 28);
$pdf->MultiCell($textAreaW, 3.6, pdf_safe($lede), 0, 'L');

$profileBoxX = VisaChecklistPdf::MARGIN + VisaChecklistPdf::CONTENT_W - $profileBoxW - 6;
$pdf->SetFillColor(45, 0, 11);
$pdf->RoundedRect($profileBoxX, $heroY + 6, $profileBoxW, $heroH - 12, 3, 'F');
$pdf->SetFont('Arial', 'B', 7);
$pdf->SetTextColor(...VisaChecklistPdf::GOLD);
$pdf->SetXY($profileBoxX + 5, $heroY + 9);
$pdf->Cell($profileBoxW - 10, 4, 'APPLICANT PROFILE', 0, 1);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(...VisaChecklistPdf::WHITE);
$pdf->SetX($profileBoxX + 5);
$pdf->Cell($profileBoxW - 10, 5, 'Indian passport', 0, 1);
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(220, 210, 215);
$pdf->SetX($profileBoxX + 5);
$pdf->Cell($profileBoxW - 10, 4.5, 'Applying from India', 0, 1);
$pdf->Pill($profileBoxX + 5, $heroY + $heroH - 12, 'Authority-specific', [255, 255, 255], VisaChecklistPdf::BURGUNDY);

$pdf->SetY($heroY + $heroH + 6);
$pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);

// ---- Application Details panel ----
$pdf->SectionHeading('Application Details');
$detY = $pdf->GetY();
$colW = (VisaChecklistPdf::CONTENT_W - 16) / 2;
$pad = 8;
$cellW = $colW - $pad;
$rows = [
    ['Destination Country', $countryName, 'Visa Category', $categoryName],
    ['Passport Nationality', 'Indian', 'Applying From', 'India'],
    ['Application Authority', visa_field_or_fallback($page['authority_name']), 'Application City', visa_field_or_fallback($page['application_centre'])],
    ['Last Updated', $page['last_reviewed_date'] ? date('d M Y', strtotime($page['last_reviewed_date'])) : 'Not yet reviewed', '', ''],
];
// Each row's height is the taller of its two cells, measured via the
// same word-wrap prediction used elsewhere, so long values (a long
// authority name, for example) never overlap the row below them.
$rowHeights = [];
foreach ($rows as $r) {
    $h = $pdf->DetailCellHeight($cellW, $r[1]);
    if ($r[2] !== '') {
        $h = max($h, $pdf->DetailCellHeight($cellW, $r[3]));
    }
    $rowHeights[] = $h;
}
$detH = $pad * 2 + array_sum($rowHeights) + (count($rows) - 1) * 2.5;

$pdf->SetFillColor(...VisaChecklistPdf::CREAM);
$pdf->SetDrawColor(...VisaChecklistPdf::BORDER);
$pdf->RoundedRect(VisaChecklistPdf::MARGIN, $detY, VisaChecklistPdf::CONTENT_W, $detH, 3, 'F');

$rowY = $detY + $pad;
foreach ($rows as $i => $r) {
    $pdf->DetailCell(VisaChecklistPdf::MARGIN + $pad, $rowY, $cellW, $r[0], $r[1]);
    if ($r[2] !== '') {
        $pdf->DetailCell(VisaChecklistPdf::MARGIN + $pad + $colW + 8, $rowY, $cellW, $r[2], $r[3]);
    }
    $rowY += $rowHeights[$i] + 2.5;
}
$pdf->SetY($detY + $detH + 6);
$pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);

// ---- Document checklist ----
$sectionCount = count($documentsByCategory);
$mandatoryCount = count(array_filter($allDocs, function ($d) { return $d['requirement_level'] === 'mandatory'; }));
$pdf->SectionHeading('Your Document Checklist', $sectionCount . ' sections | ' . $mandatoryCount . ' mandatory requirements');

$badgeColors = [
    'mandatory' => [[128, 0, 32], [255, 255, 255]],
    'conditional' => [[255, 248, 230], [128, 0, 32]],
    'recommended' => [[245, 245, 245], [107, 95, 99]],
];

if ($allDocs) {
    $docNum = 0;
    foreach ($docCategoryOrder as $catLabel) {
        if (empty($documentsByCategory[$catLabel])) {
            continue;
        }
        foreach ($documentsByCategory[$catLabel] as $doc) {
            $docNum++;
            $level = $doc['requirement_level'] ?: 'mandatory';
            $levelLabel = $requirementLevelLabels[$level] ?? 'Mandatory';
            $note = $requirementLevelNote[$level] ?? $requirementLevelNote['mandatory'];

            $textX = VisaChecklistPdf::MARGIN + 14;
            $textW = VisaChecklistPdf::CONTENT_W - 14 - 26 - 4;
            $pdf->SetFont('Arial', 'B', 9.5);
            $titleLines = $pdf->CountWrappedLines(pdf_safe($doc['label']), $textW);
            $cardH = 11 + ($titleLines > 1 ? ($titleLines - 1) * 4.2 : 0) + 4.2;

            if ($pdf->GetY() + $cardH > 269) {
                $pdf->AddPage();
            }
            $cardY = $pdf->GetY();
            $pdf->SetDrawColor(...VisaChecklistPdf::BORDER);
            $pdf->SetLineWidth(0.25);
            $pdf->RoundedRect(VisaChecklistPdf::MARGIN, $cardY, VisaChecklistPdf::CONTENT_W, $cardH, 2.5, 'D');

            // Numbered badge
            $pdf->SetFillColor(...VisaChecklistPdf::BURGUNDY);
            $pdf->RoundedRect(VisaChecklistPdf::MARGIN + 4, $cardY + 3, 7, 7, 3.5, 'F');
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->SetTextColor(...VisaChecklistPdf::WHITE);
            $pdf->SetXY(VisaChecklistPdf::MARGIN + 4, $cardY + 3);
            $pdf->Cell(7, 7, str_pad((string) $docNum, 2, '0', STR_PAD_LEFT), 0, 0, 'C');

            // Section label + requirement badge (same row)
            $pdf->SetFont('Arial', 'B', 7.5);
            $pdf->SetTextColor(...VisaChecklistPdf::BURGUNDY);
            $pdf->SetXY($textX, $cardY + 2.5);
            $pdf->Cell($textW, 4, pdf_safe(strtoupper($catLabel)), 0, 0);

            [$bg, $fg] = $badgeColors[$level] ?? $badgeColors['mandatory'];
            $badgeW = $pdf->GetStringWidth(strtoupper($levelLabel)) + 8;
            $pdf->Pill(VisaChecklistPdf::MARGIN + VisaChecklistPdf::CONTENT_W - $badgeW - 4, $cardY + 2.5, strtoupper($levelLabel), $bg, $fg);

            $copyLabel = visa_pdf_copy_requirement_label($doc);
            if ($copyLabel !== null) {
                $copyBadgeW = $pdf->GetStringWidth(strtoupper($copyLabel)) + 8;
                $pdf->Pill(VisaChecklistPdf::MARGIN + VisaChecklistPdf::CONTENT_W - $badgeW - $copyBadgeW - 8, $cardY + 2.5, strtoupper($copyLabel), [255, 248, 230], [138, 101, 30]);
            }

            // Document title
            $pdf->SetFont('Arial', 'B', 9.5);
            $pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);
            $pdf->SetXY($textX, $cardY + 6.2);
            $pdf->MultiCell($textW, 4.2, pdf_safe($doc['label']), 0, 'L');

            // Requirement-level note
            $pdf->SetFont('Arial', '', 7.5);
            $pdf->SetTextColor(...VisaChecklistPdf::MUTED);
            $pdf->SetXY($textX, $cardY + 6.2 + ($titleLines * 4.2) + 0.4);
            $pdf->Cell($textW, 3.8, pdf_safe($note), 0, 0);

            $pdf->SetXY(VisaChecklistPdf::MARGIN, $cardY + $cardH + 3);
        }
    }
} else {
    $pdf->SetFont('Arial', 'I', 9.5);
    $pdf->SetTextColor(...VisaChecklistPdf::MUTED);
    $pdf->MultiCell(0, 6, 'Document checklist for this visa category is being finalised. Contact us for the current requirements.');
    $pdf->Ln(2);
}

$pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);
$pdf->Ln(2);

// ---- Important Notice panel ----
if ($pdf->GetY() > 245) {
    $pdf->AddPage();
}
$noticeText = visa_pdf_eligibility_excerpt((string) $page['eligibility_html'], $categoryName, visa_field_or_fallback($page['authority_name']));
$pdf->SetFont('Arial', '', 8);
$noteY = $pdf->GetY();
$noteW = VisaChecklistPdf::CONTENT_W - 12;
$lines = $pdf->CountWrappedLines(pdf_safe($noticeText), $noteW);
$noteH = 11 + $lines * 4;
$pdf->SetFillColor(...VisaChecklistPdf::CREAM);
$pdf->SetDrawColor(...VisaChecklistPdf::GOLD);
$pdf->SetLineWidth(0.4);
$pdf->RoundedRect(VisaChecklistPdf::MARGIN, $noteY, VisaChecklistPdf::CONTENT_W, $noteH, 2.5, 'DF');
$pdf->SetFont('Arial', 'B', 8.5);
$pdf->SetTextColor(...VisaChecklistPdf::BURGUNDY);
$pdf->SetXY(VisaChecklistPdf::MARGIN + 6, $noteY + 4);
$pdf->Cell($noteW, 4, pdf_safe('IMPORTANT - ' . strtoupper($categoryName) . ' INFORMATION'), 0, 1);
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);
$pdf->SetX(VisaChecklistPdf::MARGIN + 6);
$pdf->MultiCell($noteW, 4, pdf_safe($noticeText), 0, 'L');
$pdf->SetY($noteY + $noteH + 6);

// ---- Key Information ----
$pdf->Ln(2);
// Reserve room for the burgundy bar (7mm) plus at least one content
// row (~7mm) together, so the bar is never stranded alone at the foot
// of a page with its first row pushed onto the next one.
if ($pdf->GetY() + 14 > 269) {
    $pdf->AddPage();
}
$keyRows = [
    ['Processing Time', visa_field_or_fallback($page['processing_time_text'], 'Not available -- confirm with the authority before applying.')],
    ['Official Government Fee', visa_field_or_fallback($page['government_fee_text'], 'Not available -- confirm with the authority before applying.')],
];
if ($serviceFees) {
    // Each fee's own label (e.g. "Visa Agency Service Fee") is already a
    // complete row label on its own -- prefixing it with "Agency Service
    // Charge (...)" as well just doubled up the wording and, for longer
    // labels, overflowed into the value column next to it.
    foreach ($serviceFees as $f) {
        $keyRows[] = [$f['label'], $f['amount_display']];
    }
} else {
    $keyRows[] = ['Agency Service Charges', 'Contact us for our current service fee for this visa category.'];
}
$keyRows[] = ['Entry Type', visa_field_or_fallback($page['entry_type'])];
$keyRows[] = ['Validity', visa_field_or_fallback($page['validity_text'])];
$keyRows[] = ['Typical Stay', visa_field_or_fallback($page['typical_stay'])];
$keyRows[] = ['Application Method', visa_field_or_fallback($page['application_method'])];

$pdf->SetFillColor(...VisaChecklistPdf::BURGUNDY);
$barY = $pdf->GetY();
$pdf->RoundedRect(VisaChecklistPdf::MARGIN, $barY, VisaChecklistPdf::CONTENT_W, 7, 1.5, 'F');
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(...VisaChecklistPdf::WHITE);
$pdf->SetXY(VisaChecklistPdf::MARGIN + 4, $barY);
$pdf->Cell(VisaChecklistPdf::CONTENT_W - 8, 7, 'KEY INFORMATION', 0, 0);
$pdf->SetY($barY + 7);

$labelW = 58;
$valueW = VisaChecklistPdf::CONTENT_W - $labelW - 8;
$zebra = false;
foreach ($keyRows as [$label, $value]) {
    $pdf->SetFont('Arial', 'B', 8.5);
    $labelLineCount = $pdf->CountWrappedLines(pdf_safe($label), $labelW - 2);
    $pdf->SetFont('Arial', '', 8.5);
    $valueLineCount = $pdf->CountWrappedLines(pdf_safe($value), $valueW);
    $rowH = max(7, max($labelLineCount, $valueLineCount) * 4 + 3);
    if ($pdf->GetY() + $rowH > 269) {
        $pdf->AddPage();
        // Continuation page: repeat the section bar so the table
        // never resumes with bare rows and no heading above them.
        $pdf->SetFillColor(...VisaChecklistPdf::BURGUNDY);
        $contBarY = $pdf->GetY();
        $pdf->RoundedRect(VisaChecklistPdf::MARGIN, $contBarY, VisaChecklistPdf::CONTENT_W, 7, 1.5, 'F');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(...VisaChecklistPdf::WHITE);
        $pdf->SetXY(VisaChecklistPdf::MARGIN + 4, $contBarY);
        $pdf->Cell(VisaChecklistPdf::CONTENT_W - 8, 7, 'KEY INFORMATION (CONTINUED)', 0, 0);
        $pdf->SetY($contBarY + 7);
    }
    $rY = $pdf->GetY();
    if ($zebra) {
        $pdf->SetFillColor(250, 246, 238);
        $pdf->Rect(VisaChecklistPdf::MARGIN, $rY, VisaChecklistPdf::CONTENT_W, $rowH, 'F');
    }
    $zebra = !$zebra;
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->SetTextColor(...VisaChecklistPdf::CHARCOAL);
    $pdf->SetXY(VisaChecklistPdf::MARGIN + 4, $rY + 1.5);
    $pdf->MultiCell($labelW - 2, 4, pdf_safe($label), 0, 'L');
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(...VisaChecklistPdf::MUTED);
    $pdf->SetXY(VisaChecklistPdf::MARGIN + 4 + $labelW, $rY + 1.5);
    $pdf->MultiCell($valueW, 4, pdf_safe($value), 0, 'L');
    $pdf->SetY($rY + $rowH);
}

$pdf->Ln(4);
$pdf->SetFont('Arial', 'I', 7.5);
$pdf->SetTextColor(...VisaChecklistPdf::MUTED);
$pdf->MultiCell(0, 4, 'General guidance: The embassy/consulate or immigration authority may request additional documents based on your profile or travel purpose. Verify current requirements with the relevant authority before travel.');

$fileSlug = preg_replace('/[^a-z0-9]+/', '-', strtolower($titleBase));
$pdf->Output('I', trim($fileSlug, '-') . '-checklist.pdf');
