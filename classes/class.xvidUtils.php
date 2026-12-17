<?php
/**
 * Class xvidUtils
 *
 * @author Nadia Ahmad <nahmad@databay.de>
 */
class xvidUtils
{

	const INTERACTIVE_VIDEO = '/xvid/';

	private const SVG_ALLOWED_ELEMENTS = [
		'g', 'defs', 'rect', 'ellipse', 'circle', 'line', 'polyline', 'polygon', 'path', 'text', 'tspan'
	];

	private const SVG_ALLOWED_ATTRIBUTES = [
		'id', 'class', 'style',
		'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
		'width', 'height', 'd', 'points', 'transform',
		'fill', 'fill-opacity', 'fill-rule',
		'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin',
		'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
		'opacity',
		'font-family', 'font-size', 'font-style', 'font-weight',
		'text-anchor', 'dx', 'dy', 'rotate', 'textLength', 'lengthAdjust',
		'viewBox', 'preserveAspectRatio', 'version',
	];

	/**
	 * @param $seconds
	 * @return array
     */
	public static function timespanArray( $seconds )
	{
		$time = [];
		if(!is_array($seconds))
		{
			$td['s'] = $seconds % 60;

			$td['m'] = (($seconds - $td['sec']) / 60) % 60;

			$td['h'] = (((($seconds - $td['sec']) / 60) -
						$td['min']) / 60) % 24;

			foreach($td as $key => $value)
			{
				$time[$key] = sprintf("%02d", $value);
			}
			return $time;
		}
		else
		{
			foreach($seconds['time'] as $key => $value)
			{
				$time[$key] = sprintf("%02d", $value);
			}
			return $time;
		}
	}

    /**
     * @param      $seconds
     * @param bool $text_instead_of_null_string
     * @param bool $empty_string_instead_of_null
     * @return string
     */
	public static function getTimeStringFromSeconds($seconds, bool $text_instead_of_null_string = false, bool $empty_string_instead_of_null = false)
	{
		$s = $seconds % 60;
		$m = (($seconds - $s) / 60) % 60;
		$h = (((($seconds - $s) / 60) - $m) / 60) % 24;

		if($seconds == 0 && $text_instead_of_null_string && !$empty_string_instead_of_null)
		{
			return 'n.n.';
		}
		else if($seconds == 0 && $empty_string_instead_of_null)
		{
			return '';
		}
		else
		{
			return self::fillZeroIfSmallerTen($h) . ':' . self::fillZeroIfSmallerTen($m) . ':' . self::fillZeroIfSmallerTen($s);
		}
	}

    /**
     * @param $number
     * @return string
     */
	protected static function fillZeroIfSmallerTen($number)
	{
		if($number < 10)
		{
			return '0' . $number;
		}

		return $number;
	}

	/**
	 * @param $value
	 * @return string
	 */
	public static function yesNoString( $value)
	{

		global $lng;
		if($value == 1)
		{
			return $lng->txt('yes');
		}
		else
		{
			return $lng->txt('no');
		}
	}

    /**
     * @param string $txt
     * @param        $name
     * @return ilTextAreaInputCkeditorGUI
     */
	public static function constructTextAreaFormElement(string $txt, $name): ilTextAreaInputCkeditorGUI
	{
		return new ilTextAreaInputCkeditorGUI(ilInteractiveVideoPlugin::getInstance()->txt($txt), $name);
	}

    /**
     * @param $path
     * @return string
     */
	public static function ensureFileSavePathExists($path): string
	{
		$path = ilFileUtils::getWebspaceDir() . self::INTERACTIVE_VIDEO . $path;
		if( ! is_dir($path))
		{
            ilFileUtils::makeDirParents($path);
		}
		return $path .'/';
	}

	public static function secureSvg(string $svg): string
	{
		$fragment = trim($svg);
		if (preg_match('/^<svg(?:\s[^>]*)?>(.*)<\/svg>$/is', $fragment, $matches)) {
			$fragment = $matches[1];
		}
		if ($fragment === '' || preg_match('/<!(?:DOCTYPE|ENTITY)/i', $fragment)) {
			return '';
		}
		// HTML serialisation writes &nbsp; which is not a valid XML entity.
		$fragment = str_replace('&nbsp;', '&#160;', $fragment);

		$dom = new DOMDocument('1.0', 'UTF-8');
		$previous = libxml_use_internal_errors(true);
		$loaded = $dom->loadXML('<svg>' . $fragment . '</svg>', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if ($loaded !== true || $dom->documentElement === null || $dom->documentElement->nodeName !== 'svg') {
			return '';
		}

		$root = $dom->documentElement;
		self::filterSvgElement($root);

		$content = '';
		foreach ($root->childNodes as $child) {
			$content .= $dom->saveXML($child);
		}
		if (trim($content) === '') {
			return '';
		}
		return '<svg>' . $content . '</svg>';
	}

	public static function getSanitizedMarkerContent(string $marker): string
	{
		$secured = self::secureSvg($marker);
		if ($secured === '') {
			return '';
		}
		return substr($secured, strlen('<svg>'), -strlen('</svg>'));
	}

	private static function filterSvgElement(DOMElement $element): void
	{
		for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
			$attribute = $element->attributes->item($i);
			if (!$attribute instanceof DOMAttr) {
				continue;
			}
			if (!in_array($attribute->name, self::SVG_ALLOWED_ATTRIBUTES, true)
				|| !self::isAllowedAttributeValue($attribute->name, $attribute->value)) {
				$element->removeAttributeNode($attribute);
			}
		}

		$child = $element->firstChild;
		while ($child !== null) {
			$next = $child->nextSibling;
			if ($child instanceof DOMCDATASection) {
				// Keep the text but never as raw CDATA section.
				$element->replaceChild($element->ownerDocument->createTextNode($child->data), $child);
			} elseif ($child instanceof DOMElement) {
				if (in_array($child->nodeName, self::SVG_ALLOWED_ELEMENTS, true)) {
					self::filterSvgElement($child);
				} else {
					$element->removeChild($child);
				}
			} elseif (!$child instanceof DOMText) {
				// comments, processing instructions, entity references
				$element->removeChild($child);
			}
			$child = $next;
		}
	}

	private static function isAllowedAttributeValue(string $name, string $value): bool
	{
		// No url(), javascript:, data:, CSS expressions, @import, markup characters or CSS escapes (\75 rl( etc.)
		if (preg_match('/url|javascript|vbscript|data:|expression|import|[<>@\\\\]/i', $value)) {
			return false;
		}
		if ($name === 'id') {
			return (bool) preg_match('/^[A-Za-z0-9_-]{1,128}$/', $value);
		}
		if ($name === 'class') {
			return (bool) preg_match('/^[A-Za-z0-9_ -]{0,256}$/', $value);
		}
		return strlen($value) <= 10000;
	}

    public static function replaceQuestionTypeWithLang(int $question_type) : string
    {
        switch($question_type) {
            case 0:
                return ilInteractiveVideoPlugin::getInstance()->txt('single_choice');
            case 1:
                return ilInteractiveVideoPlugin::getInstance()->txt('multiple_choice');
            case 2:
                return ilInteractiveVideoPlugin::getInstance()->txt('reflection');
        }
        return '-';
    }

    public static function getTextFromLangVariable(string $string) : string
    {
        return ilInteractiveVideoPlugin::getInstance()->txt($string);

    }
}
