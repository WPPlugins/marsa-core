<?php
/** One-sheet Open XML writer. Cell values remain literal text, including leading formula symbols. */
defined( 'ABSPATH' ) || exit;

final class Marsa_Core_Workbook {
    private $sheet;
    private $number = 0;
    private $size = 0;
    private $columns = array();
    private $directory = '';
    private $offset = 0;
    private $parts = 0;

    public function __construct() {
        $this->sheet = fopen( 'php://temp/maxmemory:2097152', 'w+b' );
        $this->write( '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" rightToLeft="' . ( is_rtl() ? '1' : '0' ) . '"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultColWidth="24" defaultRowHeight="20"/><sheetData>' );
    }
    private function write( $data ) {
        $this->size += strlen( $data );
        if ( $this->size > 512 * 1024 * 1024 || ! $this->sheet || strlen( $data ) !== fwrite( $this->sheet, $data ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- PHP temporary or response stream only, never a filesystem path.
            wp_die( esc_html( __('Use a smaller date range or export CSV.','marsa-core') ) );
        }
    }
    private function column( $n ) {
        $name = '';
        for ( ; $n > 0; $n = intdiv( $n - 1, 26 ) ) {
            $name = chr( 65 + ( $n - 1 ) % 26 ) . $name;
        }
        return $name;
    }
    public function row( $cells ) {
        if ( ++$this->number > 1048576 ) { wp_die( esc_html( __('Use a smaller date range or export CSV.','marsa-core') ) ); }
        $this->write( '<row r="' . $this->number . '">' );
        foreach ( $cells as $i => $value ) {
            if ( 1 === $this->number ) { $this->columns[$i] = $this->column( $i + 1 ); }
            if ( '' === $value ) { continue; }
            $text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', '', (string) $value );
            if ( mb_strlen( $text, 'UTF-8' ) > 32767 ) { wp_die( esc_html( __('A cell is too long for Excel. Use CSV or JSON.','marsa-core') ) ); }
            $text = preg_replace( '/_x([0-9a-f]{4})_/i', '_x005F_x$1_', $text );
            $this->write( '<c r="' . $this->columns[$i] . $this->number . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars( $text, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8' ) . '</t></is></c>' );
        }
        $this->write( '</row>' );
    }
    /** Uncompressed ZIP records allow streaming without requiring the PHP zip extension. */
    private function part( $name, $xml = null ) {
        if ( null === $xml ) {
            rewind( $this->sheet );
            $hash = hash_init( 'crc32b' );
            hash_update_stream( $hash, $this->sheet );
            $crc = hexdec( hash_final( $hash ) );
            $length = $this->size;
        } else {
            $crc = crc32( $xml );
            $length = strlen( $xml );
        }
        $record = pack( 'vvvvvVVVvv', 20, 0, 0, 0, 33, $crc, $length, $length, strlen( $name ), 0 );
        $local = pack( 'V', 0x04034b50 ) . $record . $name;
        $this->directory .= pack( 'Vv', 0x02014b50, 20 ) . $record . pack( 'vvvVV', 0, 0, 0, 0, $this->offset ) . $name;
        $this->offset += strlen( $local ) + $length;
        ++$this->parts;
        echo $local; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ZIP headers and XML records must stay byte-exact. Cells are XML-encoded in row().
        if ( null === $xml ) { rewind( $this->sheet ); fpassthru( $this->sheet ); }
        else { echo $xml; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ZIP headers and XML records must stay byte-exact. Cells are XML-encoded in row().
    }
    public function download() {
        $this->write( '</sheetData><autoFilter ref="A1:' . end( $this->columns ) . $this->number . '"/></worksheet>' );
        header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
        header( 'Content-Disposition: attachment; filename="marsa-entries.xlsx"' );
        header( 'X-Content-Type-Options: nosniff' );
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $root = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel;
        $this->part( '[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>' );
        $this->part( '_rels/.rels', $root . '/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
        $this->part( 'xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="' . $rel . '"><sheets><sheet name="Marsa" sheetId="1" r:id="rId1"/></sheets></workbook>' );
        $this->part( 'xl/_rels/workbook.xml.rels', $root . '/worksheet" Target="worksheets/sheet1.xml"/></Relationships>' );
        $this->part( 'xl/worksheets/sheet1.xml' );
        fclose( $this->sheet ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- PHP temporary or response stream only, never a filesystem path.
        echo $this->directory . pack( 'VvvvvVVv', 0x06054b50, 0, 0, $this->parts, $this->parts, strlen( $this->directory ), $this->offset, 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ZIP headers and XML records must stay byte-exact. Cells are XML-encoded in row().
    }
}
