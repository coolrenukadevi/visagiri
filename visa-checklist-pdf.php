<?php
/**
 * Dynamic, per-(country,category) checklist PDF -- the "Download X
 * Checklist (PDF)" button on includes/visa-content/country-visa-page.php.
 * Reuses the same validated lookup as visa-category-page.php (no fake
 * data, no cross-category leakage: the SQL join is keyed on the exact
 * country_visa_pages row these two slugs resolve to) and the project's
 * existing vendored FPDF library (see b2b-invoice-pdf.php for the same
 * pattern), rather than adding a second PDF toolchain.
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
$documentsByCategory = [];
foreach ($docsStmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
    $documentsByCategory[$d['category']][] = $d;
}
$docCategoryOrder = ['Basic Documents', 'Financial Documents', 'Travel Documents', 'Supporting Documents'];
$requirementLevelLabels = ['mandatory' => 'Mandatory', 'conditional' => 'Conditional', 'recommended' => 'Recommended'];

function pdf_safe(?string $text): string
{
    return iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $text) ?: (string) $text;
}

require_once __DIR__ . '/includes/lib/fpdf.php';

class VisaChecklistPdf extends FPDF
{
    public $docTitle = '';

    function Header()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(128, 0, 32);
        $this->Cell(0, 9, 'VISA AGENCY', 0, 1);
        $this->SetFont('Arial', '', 8.5);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, 'info@visaagency.in  |  +91 78448 19819  |  visaagency.in', 0, 1);
        $this->SetDrawColor(212, 165, 44);
        $this->SetLineWidth(0.7);
        $this->Line(10, 20, 200, 20);
        $this->Ln(7);
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(20, 20, 20);
        $this->Cell(0, 8, $this->docTitle, 0, 1);
    }

    function Footer()
    {
        $this->SetY(-16);
        $this->SetFont('Arial', 'I', 7.5);
        $this->SetTextColor(130, 130, 130);
        $this->MultiCell(0, 4, 'General guidance only, not legal or immigration advice. Verify current requirements with the relevant embassy, consulate or immigration authority before applying.', 0, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    function LabelRow($label, $value, $bold = false)
    {
        $this->SetFont('Arial', '', 9.5);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(55, 6.5, pdf_safe($label), 0, 0);
        $this->SetFont('Arial', $bold ? 'B' : '', 9.5);
        $this->SetTextColor(20, 20, 20);
        $this->MultiCell(0, 6.5, pdf_safe((string) $value), 0, 1);
    }

    function SectionTitle($title)
    {
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(128, 0, 32);
        $this->Cell(0, 8, pdf_safe($title), 0, 1);
        $this->SetDrawColor(230, 230, 230);
        $this->SetLineWidth(0.2);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(3);
        $this->SetTextColor(20, 20, 20);
    }

    function DocRow($label, $levelText)
    {
        $this->SetFont('Arial', '', 9.5);
        $y0 = $this->GetY();
        $this->SetX(14);
        $this->Cell(5, 6, chr(149), 0, 0);
        $this->MultiCell(150, 6, pdf_safe($label), 0, 'L');
        $y1 = $this->GetY();
        $this->SetXY(170, $y0);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(212, 165, 44);
        $this->Cell(30, 6, pdf_safe($levelText), 0, 1, 'R');
        $this->SetTextColor(20, 20, 20);
        $this->SetY(max($y1, $y0 + 6));
    }
}

$pdf = new VisaChecklistPdf();
$pdf->docTitle = $titleBase . ' - Document Checklist';
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SectionTitle('Application Details');
$pdf->LabelRow('Destination Country:', $countryName);
$pdf->LabelRow('Visa Category:', $categoryName, true);
$pdf->LabelRow('Passport Nationality:', 'Indian');
$pdf->LabelRow('Applying From:', 'India');
$pdf->LabelRow('Application Authority:', visa_field_or_fallback($page['authority_name']));
if ($page['last_reviewed_date']) {
    $pdf->LabelRow('Last Updated:', date('d M Y', strtotime($page['last_reviewed_date'])));
}

$pdf->SectionTitle($categoryName . ' - Required Documents');
if ($documentsByCategory) {
    foreach ($docCategoryOrder as $catLabel) {
        if (empty($documentsByCategory[$catLabel])) {
            continue;
        }
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(60, 60, 60);
        $pdf->Cell(0, 7, pdf_safe($catLabel), 0, 1);
        $pdf->SetTextColor(20, 20, 20);
        foreach ($documentsByCategory[$catLabel] as $doc) {
            $level = $requirementLevelLabels[$doc['requirement_level']] ?? 'Mandatory';
            $pdf->DocRow($doc['label'], $level);
        }
        $pdf->Ln(2);
    }
} else {
    $pdf->SetFont('Arial', 'I', 9.5);
    $pdf->MultiCell(0, 6, 'Document checklist for this visa category is being finalised. Contact us for the current requirements.');
}

$pdf->SectionTitle('Key Information');
$pdf->LabelRow('Processing Time:', visa_field_or_fallback($page['processing_time_text'], 'Not available -- confirm with the authority before applying.'));
$pdf->LabelRow('Official Government Fee:', visa_field_or_fallback($page['government_fee_text'], 'Not available -- confirm with the authority before applying.'));
$pdf->LabelRow('Entry Type:', visa_field_or_fallback($page['entry_type']));
$pdf->LabelRow('Validity:', visa_field_or_fallback($page['validity_text']));
$pdf->LabelRow('Typical Stay:', visa_field_or_fallback($page['typical_stay']));
$pdf->LabelRow('Application Method:', visa_field_or_fallback($page['application_method']));

$pdf->Ln(4);
$pdf->SetFont('Arial', 'I', 8.5);
$pdf->SetTextColor(130, 130, 130);
$pdf->MultiCell(0, 4.5, 'The embassy/consulate may ask for additional documents based on your profile or travel purpose. For personalised guidance, contact VISA AGENCY at info@visaagency.in or +91 78448 19819.');

$fileSlug = preg_replace('/[^a-z0-9]+/', '-', strtolower($titleBase));
$pdf->Output('I', trim($fileSlug, '-') . '-checklist.pdf');
