<?php

declare(strict_types=1);

namespace OCA\ArbeitszeitCheck\Tests\Unit\L10n;

use PHPUnit\Framework\TestCase;

/**
 * Pins the binding style rule for the single Spanish catalog (es): neutral
 * pan-Spanish that reads naturally in Spain and Latin America.
 *
 *  - formal "usted", never "tú"
 *  - no regionalisms from either side (fichar, pulse, añadir, baja por
 *    enfermedad, abono, plus, coche, cuadrante, año natural, …)
 *  - one term per concept (registro de tiempo, horas extra, remunerado,
 *    período, día compensatorio)
 *  - «X» without inner spaces; straight quotes only around literal technical
 *    values ("status", "%1$s") and in HTML attributes
 *  - "…" instead of "..."
 *
 * Each rule lists the preferred wording so a failing string can be fixed
 * without looking anything up.
 */
final class SpanishNeutralStyleContractTest extends TestCase
{
	/**
	 * PCRE (no delimiters, matched case-insensitively) => preferred wording.
	 */
	private const FORBIDDEN = [
		// Regionalisms (Spain)
		'\bfich(?:a|ar|aje|ajes|ado|ados|ada|adas|e|é|en|ó|aron|ando)\b' => 'registrar la entrada/salida, registro de entrada/salida',
		'\bpuls(?:e|a|ar|ando|ó|en)\b' => 'haga clic en / seleccione / presione (teclas)',
		'\ba[ñ]ad|\ba[ñ]ád' => 'agregar',
		'\bbajas? (?:por enfermedad|médicas?)\b' => 'ausencia por enfermedad',
		'(?:%n|\d) de baja\b' => '%n por enfermedad',
		'\babon(?:o|os|ar|a|an|ado|ados|ada|adas|aría|ó)\b' => 'pago/pagar, o acreditar si se suman horas',
		'\bplus(?:es)?\b' => 'recargo',
		'\bcoches?\b' => 'automóvil',
		'\bcuadrantes?\b' => 'planificación de turnos',
		'\b(?:días?|mes(?:es)?|años?|semanas?) naturale?s?\b' => 'día/mes/año/semana calendario',
		// Calques and competing terms
		'\bentradas? de tiempo\b' => 'registro(s) de tiempo',
		'\bhoras extras\b' => 'horas extra',
		'\bd[íi]as? de compensación\b' => 'día compensatorio',
		'\bretribuid[oa]s?\b' => 'remunerado',
		'\bperiodos?\b' => 'período',
		// Register: formal "usted"
		'\b(?:tú|tienes|puedes|quieres|debes|necesitas|tu|tus)\b' => 'usted: tiene, puede, su',
		// Typography
		'«\s|\s»' => '«X» sin espacios interiores',
		'\.\.\.' => '…',
	];

	/** msgid => reason, for the rare string that legitimately matches a rule. */
	private const ALLOWED = [];

	/** @return array<string, string|list<string>> */
	private function catalog(): array
	{
		$path = dirname(__DIR__, 3) . '/l10n/es.json';
		$data = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
		return $data['translations'] ?? [];
	}

	/** @return iterable<array{string, string}> msgid, text (plural forms flattened) */
	private function texts(): iterable
	{
		foreach ($this->catalog() as $msgid => $value) {
			if (isset(self::ALLOWED[$msgid])) {
				continue;
			}
			foreach (is_array($value) ? $value : [$value] as $text) {
				if (is_string($text)) {
					yield [$msgid, $text];
				}
			}
		}
	}

	public function testSpanishUsesNeutralTermsFormalRegisterAndTypography(): void
	{
		$violations = [];
		foreach ($this->texts() as [$msgid, $text]) {
			foreach (self::FORBIDDEN as $pattern => $preferred) {
				if (preg_match('/' . $pattern . '/iu', $text, $m) === 1) {
					$violations[] = "«{$m[0]}» → {$preferred}\n    msgid: {$msgid}";
				}
			}
		}
		self::assertSame([], $violations, "es style violations:\n" . implode("\n", $violations));
	}

	public function testSpanishUsesAngleQuotesForUiText(): void
	{
		$violations = [];
		foreach ($this->texts() as [$msgid, $text]) {
			// Straight quotes not opened by an HTML attribute (="…") whose
			// content is not a literal technical value.
			if (preg_match_all('/(?<![=\w])"([^"<>]+)"/u', $text, $all) === 0) {
				continue;
			}
			foreach ($all[1] as $inner) {
				if (preg_match('/^[a-z0-9_%$.\-]+$/', $inner) !== 1) {
					$violations[] = "\"{$inner}\" → «{$inner}»\n    msgid: {$msgid}";
				}
			}
		}
		self::assertSame([], $violations, "es quote violations:\n" . implode("\n", $violations));
	}
}
