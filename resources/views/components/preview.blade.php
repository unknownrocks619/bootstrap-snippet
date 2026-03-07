<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $component->name_bsc }} — Preview</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body { margin: 0; padding: 0; overflow-x: hidden; max-width: 100%; }
        img  { max-width: 100%; height: auto; }
        * { box-sizing: border-box; }
        {{ $component->getPageStyles() }}
    </style>
</head>
<body>
    @foreach($component->layouts as $layout)
        @php
            $section = $sectionService->getSection($layout->section_key_bsl);
            if (!$section) continue;

            $html   = $section['html'];
            $config = $layout->config_bsl ?? [];

            // ── Repeater blocks: {{#key}}...template...{{/key}} ──────────
            preg_match_all('/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s', $html, $repeaterMatches, PREG_SET_ORDER);
            foreach ($repeaterMatches as $match) {
                $repeaterKey = $match[1];
                $template    = $match[2];

                $items = $config[$repeaterKey] ?? [];
                if (empty($items)) {
                    foreach ($section['fields'] as $field) {
                        if ($field['key'] === $repeaterKey && isset($field['default'])) {
                            $items = $field['default'];
                            break;
                        }
                    }
                }

                $rendered = '';
                foreach ((array) $items as $idx => $item) {
                    $itemHtml = $template;
                    foreach ((array) $item as $k => $v) {
                        $itemHtml = str_replace('{{' . $k . '}}', e((string) $v), $itemHtml);
                    }
                    // Make IDs unique per layout instance using layout ID prefix
                    $itemHtml = str_replace('{{_idx}}', $layout->getKey() . '_' . ($idx + 1), $itemHtml);
                    $rendered .= $itemHtml;
                }

                $html = str_replace($match[0], $rendered, $html);
            }

            // ── Scalar placeholders ───────────────────────────────────────
            foreach ($section['fields'] as $field) {
                if ($field['type'] === 'repeater') continue;
                $value = (string) ($config[$field['key']] ?? ($field['default'] ?? ''));
                if ($field['type'] === 'embed') {
                    $value = \Binod\BootstrapSnippet\Models\SnippetLayout::normalizeEmbedUrl($value);
                }
                $safe  = in_array($field['type'], ['textarea']) ? $value : e($value);
                $html  = str_replace('{{' . $field['key'] . '}}', $safe, $html);
            }

            // Apply layout_type (bidirectional)
            $layoutType = $layout->layout_type_bsl ?? 'container';
            if ($layoutType === 'container-fluid') {
                $html = preg_replace('/class="([^"]*)\bcontainer\b(?!-fluid)([^"]*)"/', 'class="$1container-fluid$2"', $html);
            } else {
                $html = preg_replace('/\bcontainer-fluid\b/', 'container', $html);
            }
        @endphp
        {!! $html !!}
    @endforeach

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
