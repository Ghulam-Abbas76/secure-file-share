<?php

namespace App\Services;

class DocxConversionService
{
    /**
     * Convert DOCX file to HTML for preview
     * DOCX is a ZIP archive containing XML files
     * 
     * @param string $filePath Path to the decrypted DOCX file content (binary string)
     * @return string HTML representation of the document
     */
    public function convertToHtml(string $filePath): string
    {
        try {
            $zip = new \ZipArchive();
            
            // Create a temporary file to work with
            $tempFile = tempnam(sys_get_temp_dir(), 'docx_');
            file_put_contents($tempFile, $filePath);
            
            if ($zip->open($tempFile) !== true) {
                unlink($tempFile);
                throw new \Exception('Failed to open DOCX file');
            }

            // Extract document.xml which contains the main content
            $docXml = $zip->getFromName('word/document.xml');
            $zip->close();
            unlink($tempFile);

            if (!$docXml) {
                throw new \Exception('document.xml not found in DOCX');
            }

            return $this->parseDocumentXml($docXml);
        } catch (\Exception $e) {
            \Log::error('DOCX conversion failed: ' . $e->getMessage());
            return '<p style="color: red;">Error converting DOCX file: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }

    /**
     * Parse Word document.xml and convert to HTML
     */
    private function parseDocumentXml(string $xml): string
    {
        try {
            $dom = new \DOMDocument();
            $dom->loadXML($xml);
            
            $html = '<div style="font-family: Arial, sans-serif; line-height: 1.6; padding: 20px;">';
            
            // Get all paragraphs
            $paragraphs = $dom->getElementsByTagName('p');
            
            foreach ($paragraphs as $p) {
                $paraHtml = '<p style="margin-bottom: 10px;">';
                
                // Process text runs in this paragraph
                $runs = $p->getElementsByTagName('r');
                
                foreach ($runs as $run) {
                    $runProperties = $run->getElementsByTagName('rPr')->item(0);
                    $text = $run->getElementsByTagName('t')->item(0);
                    
                    if (!$text) continue;
                    
                    $content = htmlspecialchars($text->textContent);
                    
                    // Apply formatting from run properties
                    $style = '';
                    if ($runProperties) {
                        if ($runProperties->getElementsByTagName('b')->length > 0) {
                            $style .= 'font-weight: bold;';
                        }
                        if ($runProperties->getElementsByTagName('i')->length > 0) {
                            $style .= 'font-style: italic;';
                        }
                        if ($runProperties->getElementsByTagName('u')->length > 0) {
                            $style .= 'text-decoration: underline;';
                        }
                    }
                    
                    if ($style) {
                        $paraHtml .= '<span style="' . $style . '">' . $content . '</span>';
                    } else {
                        $paraHtml .= $content;
                    }
                }
                
                // Handle paragraph properties (alignment, etc)
                $pPr = $p->getElementsByTagName('pPr')->item(0);
                $pStyle = '';
                if ($pPr) {
                    $jc = $pPr->getElementsByTagName('jc')->item(0);
                    if ($jc) {
                        $align = $jc->getAttribute('w:val');
                        if ($align === 'center') {
                            $pStyle .= 'text-align: center;';
                        } elseif ($align === 'right') {
                            $pStyle .= 'text-align: right;';
                        } elseif ($align === 'both') {
                            $pStyle .= 'text-align: justify;';
                        }
                    }
                }
                
                if ($pStyle) {
                    $paraHtml = str_replace('<p style="margin-bottom: 10px;">', '<p style="margin-bottom: 10px;' . $pStyle . '">', $paraHtml);
                }
                
                $paraHtml .= '</p>';
                $html .= $paraHtml;
            }
            
            $html .= '</div>';
            
            return $html ?: '<p>No content found in document</p>';
        } catch (\Exception $e) {
            \Log::error('XML parsing failed: ' . $e->getMessage());
            return '<p style="color: red;">Error parsing document content</p>';
        }
    }
}
