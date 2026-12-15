<?php
/* Small helper to draw form fields. */
function field(string $name, string $label, $value = '', string $type = 'text', array $options = []): string {
    $n = e($name); $l = e($label);
    if ($type === 'checkbox') return "<label class=\"check\"><input type=\"checkbox\" name=\"$n\" value=\"1\"" . ($value ? ' checked' : '') . "> $l</label>";
    if ($type === 'select') {
        $o = '';
        foreach ($options as $k => $text) $o .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($text) . '</option>';
        return "<label>$l<select name=\"$n\">$o</select></label>";
    }
    if ($type === 'textarea') return "<label>$l<textarea name=\"$n\" rows=\"4\">" . e($value) . '</textarea></label>';
    if ($type === 'file') return "<label>$l<input type=\"file\" name=\"$n\"></label>";
    return "<label>$l<input type=\"$type\" name=\"$n\" value=\"" . e($value) . '"' . ($type === 'number' ? ' step="any" min="0"' : '') . '></label>';
}
function admin_view(string $name, array $data): void { view("admin_$name", $data); }
const UPLOADS = ROOT . '/public/uploads';
const PRIVATE_FILES = ROOT . '/storage/private';
