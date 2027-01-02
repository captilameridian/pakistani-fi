<?php
/** Contacts of the Embassy of Pakistan in Stockholm and the honorary consulate in Helsinki.
 *  An ordinary page, so names and numbers can be changed in WordPress under Pages. */
defined( 'ABSPATH' ) || exit;

/** Checked against mofa.gov.pk/stockholm and honoraryconsulatepakistan.fi on 2 January 2027. */
function pf_embassy(): string {
	$mail  = static fn( string $a ) => sprintf( '<a href="mailto:%1$s">%1$s</a>', $a );
	$phone = '<a href="tel:+46850353070">+46 8 50 353 070</a>';
	$facts = static function ( array $rows ) {
		$html = '<dl class="facts">';
		foreach ( $rows as $label => $value ) {
			$html .= "<div><dt>$label</dt><dd>$value</dd></div>";
		}
		return $html . '</dl>';
	};
	return '<p>The Embassy of Pakistan in Stockholm serves Pakistanis in Finland. Passports and document attestation are handled there, not in Helsinki. Pakistani.fi is not part of the embassy.</p>
<h2>Which contact do you need?</h2>
' . $facts( array(
		'Attestation, power of attorney, birth registration and consular advice' => $mail( 'consularservice@pakistanembassy.se' ),
		'Passports'                       => $mail( 'passport@pakistanembassy.se' ),
		'Suggestions and complaints'      => $mail( 'suggestions@pakistanembassy.se' ),
		'NICOP, POC and CNIC'             => 'Apply to NADRA online at <a href="https://id.nadra.gov.pk/">id.nadra.gov.pk</a>',
		'Visa for Pakistan'               => 'Apply to NADRA online at <a href="https://visa.nadra.gov.pk/">visa.nadra.gov.pk</a>',
	) ) . '
<h2>Key people at the embassy</h2>
' . $facts( array(
		'Ambassador'                                                     => 'Ahmed Amjad Ali',
		'Counsellor and Head of Chancery, contact for the Pakistani community' => 'Taimur Zulfiqar<br>' . $mail( 'consular@pakistanembassy.se' ),
		'Trade and Investment Counsellor, for imports and exports only'  => 'Ahsan Riaz Chaudhary<br>' . $mail( 'tic.stockholm@commerce.gov.pk' ),
	) ) . '
<h2>Calling and visiting</h2>
' . $facts( array(
		'Phone'           => $phone,
		'Phone hours'     => 'Monday to Thursday 14:30 to 16:30 Finnish time (13:30 to 15:30 in Stockholm)',
		'Visiting hours'  => 'Monday to Thursday 9:00 to 12:00, Friday 9:00 to 11:00, Stockholm time',
		'Visiting address' => 'Karlavägen 65, 1st floor, 114 49 Stockholm, Sweden',
		'Postal address'  => 'P.O. Box 5872, 102 40 Stockholm, Sweden',
	) ) . '
<p>Book an appointment before you travel, by email or phone. Give your name, phone number and the date you would like. The embassy closes on Pakistani and Swedish holidays, so check its <a href="https://mofa.gov.pk/stockholm-holidays">holiday list</a> first.</p>
<h2>Honorary consulate in Helsinki</h2>
' . $facts( array(
		'Honorary Consul General'     => 'Wille Eerola',
		'Email'                       => $mail( 'consul@honoraryconsulatepakistan.fi' ),
		'Urgent cases, on WhatsApp'   => '<a href="https://wa.me/358405316720">+358 40 531 6720</a>',
		'Meetings'                    => 'By appointment only',
		'Website'                     => '<a href="https://honoraryconsulatepakistan.fi/welcome/">honoraryconsulatepakistan.fi</a>',
	) ) . '
<p>The consulate helps with questions about business, education, travel and culture. It does not handle visas or attest documents.</p>
<p><em>Checked on 2 January 2027 against the <a href="https://mofa.gov.pk/stockholm-contact-details">embassy\'s contact page</a>, its <a href="https://mofa.gov.pk/stockholm-team">team page</a> and the consulate\'s website. Something changed? <a href="/contact/">Tell us</a>.</em></p>';
}

function pf_add_embassy_page(): void {
	pf_page( 'embassy', 'Embassy and consulate contacts', pf_embassy() );
	update_option( 'pf_embassy_added', 1 );
}
// A site set up with an earlier version gets the page by itself, once.
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && ! get_option( 'pf_embassy_added' ) ) {
		pf_add_embassy_page();
	}
}, 50 );
