<?php
/*
Plugin Name: DEDDIE Outages Widget
Description: Προβάλλει διακοπές ρεύματος από το siteapps.deddie.gr με βάση PrefectureID & MunicipalityID.
Version: 1.2
Author: Giorgos Iliopoulos
*/

if (!defined('ABSPATH')) exit;

class DeddieOutagesWidget
{
    public function __construct()
    {
        add_shortcode('deddie_outages', [$this, 'render_shortcode']);
    }

    public function render_shortcode($atts)
    {
        $atts = shortcode_atts([
            'prefecture' => '',
            'municipalities' => '', 
        ], $atts);

        $prefecture_id = intval($atts['prefecture']);
        $municipalities = array_filter(array_map('trim', explode(',', $atts['municipalities'])), 'is_numeric');

        if (!$prefecture_id || empty($municipalities)) {
            return '<div style="padding:15px;border:1px solid #ccc;border-radius:8px;background:#f9f9f9;font-family:sans-serif;">⚙️ Παρακαλώ δώστε Prefecture ID και τουλάχιστον έναν Municipality ID στο shortcode.</div>';
        }

        $outages = [];

        foreach ($municipalities as $municipality_id) {
            $url = 'https://siteapps.deddie.gr/Outages2Public/?Length=4';
            $args = [
                'headers' => [
                    'Accept' => '*/*',
                    'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'User-Agent' => 'Mozilla/5.0 (compatible; WP-Deddie-Plugin/1.0)'
                ],
                'body' => http_build_query([
                    'PrefectureID' => $prefecture_id,
                    'MunicipalityID' => $municipality_id,
                    'X-Requested-With' => 'XMLHttpRequest'
                ]),
                'timeout' => 15,
            ];

            $response = wp_remote_post($url, $args);

            if (is_wp_error($response)) continue;

            $body = wp_remote_retrieve_body($response);
            if (!$body) continue;

            // Parse HTML
            libxml_use_internal_errors(true);
            $doc = new DOMDocument();
            $doc->loadHTML(mb_convert_encoding($body, 'HTML-ENTITIES', 'UTF-8'));
            $rows = $doc->getElementsByTagName('tr');

            foreach ($rows as $row) {
                $cols = $row->getElementsByTagName('td');
                if ($cols->length >= 6) {
                    $outages[] = [
                        'from' => trim($cols->item(0)->textContent),
                        'to' => trim($cols->item(1)->textContent),
                        'municipality' => trim($cols->item(2)->textContent),
                        'description' => trim($cols->item(3)->textContent),
                        'note' => trim($cols->item(4)->textContent),
                        'purpose' => trim($cols->item(5)->textContent),
                    ];
                }
            }
        }

        if (empty($outages)) {
            return '<div style="padding:20px;border:1px solid #ccc;border-radius:12px;background:#fafafa;text-align:center;color:#555;">⚡ Δεν υπάρχουν προγραμματισμένες διακοπές ρεύματος.</div>';
        }

        ob_start();
?>
        <div style="border:1px solid #eee;border-radius:12px;padding:20px;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,0.05);margin:0 auto;">
            <h3 style="margin-top:0;margin-bottom:15px;font-weight:500;font-size:1.25rem;color:#333;">Προγραμματισμένες Διακοπές Ρεύματος</h3>
            <ul style="list-style:none;padding-left:0;margin:0;">
                <?php foreach ($outages as $out): ?>
                    <li style="margin-bottom:15px;padding:12px;border-left:4px solid #f39c12;background:#fdf6e3;border-radius:6px;">
                        <div style="font-size:0.95rem;color:#555;"><strong>Από:</strong> <?php echo esc_html($out['from']); ?> <strong>Έως:</strong> <?php echo esc_html($out['to']); ?></div>
                        <div style="font-size:0.95rem;color:#555;"><strong>Περιοχή:</strong> <?php echo esc_html($out['municipality']); ?></div>
                        <div style="font-size:0.95rem;color:#555;"><strong>Περιγραφή:</strong> <?php echo esc_html($out['description']); ?></div>
                        <div style="font-size:0.95rem;color:#555;"><strong>Σκοπός:</strong> <?php echo esc_html($out['purpose']); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div style="text-align:right;margin-top:15px;font-size:0.75rem;color:#888;display:flex;align-items:center;justify-content:flex-end;">
                <span>Powered by DEDDIE</span>
                <img src="https://www.deddie.gr/wp-content/themes/deddie/static/logo.svg" alt="DEDDIE" style="height:18px;margin-left:6px;margin-bottom:0;">
            </div>
        </div>
<?php
        return ob_get_clean();
    }
}

new DeddieOutagesWidget();
