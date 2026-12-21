<?php
/*
	PHP to set the publication year in a MODS to 2020 (~dateIssued) if empty or not year is set
*/

$yearIssued = 2020;



$xmlFileOld = 'MODS.test.xml';
$xmlFileNew = 'MODS.test.New.xml';



$xmlCode = @file_get_contents($xmlFileOld);

$dom = new DOMDocument();
$dom->loadXML( $xmlCode );
$xPath = new DOMXPath($dom);
$xPath->registerNamespace('mods', 'http://www.loc.gov/mods/v3');



// vvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvv
$updateMe = false;


$years = $xPath->query('//mods:mods/mods:originInfo/mods:dateIssued[@encoding="w3cdtf" and @keyDate="yes"]');

if ($years->length > 0) {
	foreach ($years as $node) { // looping, even though there is only one such element
		if ( abs( @intval($node->nodeValue) - $yearIssued ) > 1000 ) { // tweak, works with 'sine anno' too
			$node->nodeValue = $yearIssued;
			$updateMe = true;
		}
	}
} else { // Creating a new <originInfo> element with <dateIssued> and insert it
	$mods = $xPath->query('//mods:mods')->item(0) or die( 'ERROR: no <mods> element in ' . $xmlFileOld . " !\r\n" );
	// insert before the first <originInfo> with <dateOther>, else at the end (null):
	$ref = $xPath->query('mods:originInfo[mods:dateOther]', $mods)->item(0);
	// no prefix if MODS is the default namespace:
	$ns = $mods->isDefaultNamespace('http://www.loc.gov/mods/v3') ? null : 'http://www.loc.gov/mods/v3';
	$originInfo = $ns ? $dom->createElementNS($ns, 'mods:originInfo') : $dom->createElement('originInfo');
	$dateIssued = $ns ? $dom->createElementNS($ns, 'mods:dateIssued', $yearIssued) : $dom->createElement('dateIssued', $yearIssued);
	$dateIssued->setAttribute('encoding', 'w3cdtf');
	$dateIssued->setAttribute('keyDate', 'yes');
	$originInfo->appendChild($dateIssued);
	$mods->insertBefore($originInfo, $ref);
	$updateMe = true;
}


// ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^



if ( !$updateMe ) {
	die( 'All OK in ' . $xmlFileOld . " !\r\n" );
}
echo 'Updating ' . $xmlFileOld . " ....\r\n";
if ( $dom->save($xmlFileNew) === false ) {
	die( 'ERROR: could not save ' . $xmlFileNew . " !\r\n" );
}
echo 'Successfully saved as ' . $xmlFileNew . " !\r\n";
