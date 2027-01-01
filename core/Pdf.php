<?php
// core/Pdf.php - thin wrapper over dompdf.
//
// Rendered via views passed through Pdf::fromView() which captures the
// standalone HTML templates in views/pdf/. dompdf is a Composer dep -
// when vendor/autoload.php is absent the app still runs and render()
// throws a clear 'not installed' error.

class Pdf
{
    public static function available()
    {
        return class_exists('Dompdf\Dompdf');
    }

    /**
     * Render an HTML string and stream it as a download.
     * $paper: 'A4' | 'A5' etc, $orientation: 'portrait' | 'landscape'
     */
    public static function render($html, $filename, $paper = 'A4', $orientation = 'portrait')
    {
        if (!self::available()) {
            throw new RuntimeException(
                'PDF engine not installed - run "composer install" on this server'
            );
        }

        $pdf = new Dompdf\Dompdf([
            'isRemoteEnabled' => false,   // no external fetches inside PDFs
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'DejaVu Sans',  // full UTF-8 (KES etc.)
        ]);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper($paper, $orientation);
        $pdf->render();
        $pdf->stream($filename, ['Attachment' => true]);
    }

    /**
     * Render a view file (no layout) to an HTML string.
     * Same data-extract convention as Controller::view().
     */
    public static function renderView($view, array $data = [])
    {
        $file = VIEWS_PATH . str_replace('.', DS, $view) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("PDF view not found: $view");
        }
        extract($data);
        ob_start();
        require $file;
        return ob_get_clean();
    }
}
