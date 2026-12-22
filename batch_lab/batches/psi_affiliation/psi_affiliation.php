<?php


/*

Change all author affiliation of a csv.

*/


$CURRENT_PID = 24608;
$DEBUG = false;



$xmlFileOld = 'MODS/' . $CURRENT_PID . '.xml';
$xmlFileNew = 'MODS/' . $CURRENT_PID . '.New.xml';



class CSVReader {
    private $file;
    private $delimiter;

    public function __construct($file, $delimiter = ';') {
        $this->file = $file;
        $this->delimiter = $delimiter;
    }

    public function read() {
        if(!file_exists($this->file) || !is_readable($this->file)) return false;

        $data = [];
        $header = [];

        if(($handle = fopen($this->file, 'r')) !== false) {
            while(($row = fgetcsv($handle, 1000, $this->delimiter, '"', '')) !== false) {
                if(empty($header)) $header = $row;
                else $data[] = array_combine($header, $row);
            }
            fclose($handle);
        }

        return $data;
    }
}

$csv = new CSVReader('dummy_data.csv');
$data = $csv->read();
//print_r($data);

$data_association = []; 
foreach($data as $row) {
    $pub_id = $row['pub_id'];
    $author_id = $row['psi_author_id'];

    // $data without author id and pub id
    $affiliation = $row;
    unset($affiliation['pub_id']);
    unset($affiliation['psi_author_id']);

    if(!isset($data_association[$pub_id])) $data_association[$pub_id] = [];
    if(!isset($data_association[$pub_id][$author_id])) $data_association[$pub_id][$author_id] = $affiliation;
}

//print_r($data_association);



$xmlCode = @file_get_contents($xmlFileOld);

$dom = new DOMDocument();
$dom->loadXML( $xmlCode );
$xPath = new DOMXPath($dom);
$xPath->registerNamespace('mods', 'http://www.loc.gov/mods/v3');



// vvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvvv
$updateMe = false;

$pub_author_data = $data_association[$CURRENT_PID] ?? [];
$nodes = $xPath->query(
    '//mods:mods/mods:name[@type="personal"]
     /mods:alternativeName[@altType="formal_name"]
     /mods:nameIdentifier[@type="authorId"]'
);

foreach($nodes as $node) {
    $author_id = $node->nodeValue; 
    $author_id = str_replace('psi-authors:', '', $author_id); // bcs nodeValue = 'psi-authors:12345'

    if(isset($pub_author_data[$author_id])) {
        if($DEBUG) print("Found PSI author_id: $author_id, updating affiliation...\n");
        $new_affiliation = $pub_author_data[$author_id];
        
        // get all affiliation nodes in the curr node 
        $affiliation_nodes = $xPath->query(
            'ancestor::mods:name/mods:affiliation[@type="group" or @type="section" or @type="department" or @type="division"]',
            $node
        );

        $affiliation_types = ['group', 'section', 'department', 'division'];
        foreach($affiliation_types as $type) {
            $affiliation_node = null;
            foreach($affiliation_nodes as $anode) {
                if($anode->getAttribute('type') === $type) {
                    $affiliation_node = $anode;
                    break;
                }
            }

            if($affiliation_node) {
                if($affiliation_node->nodeValue === ($new_affiliation[$type] ?? '')) {
                    if($DEBUG) print("Affiliation for author_id: $author_id, type: $type is already up-to-date, skipping...\n");
                    continue;
                }

                if($DEBUG) print("Updated affiliation for author_id: $author_id, type: $type, old value: " . $affiliation_node->nodeValue . ", new value: " . ($new_affiliation[$type] ?? '') . "\n");
                $affiliation_node->nodeValue = $new_affiliation[$type] ?? '';
            }
            else {
                // create new affiliation node
                $mods = $xPath->query('//mods:mods')->item(0) or die( 'ERROR: no <mods> element in ' . $xmlFileOld . " !\r\n" );
                $ns = $mods->isDefaultNamespace('http://www.loc.gov/mods/v3') ? null : 'http://www.loc.gov/mods/v3';
                $new_affiliation_node = $ns ? $dom->createElementNS($ns, 'mods:affiliation', $new_affiliation[$type] ?? '') : $dom->createElement('affiliation', $new_affiliation[$type] ?? '');
                $new_affiliation_node->setAttribute('type', $type);

                if($affiliation_nodes->length > 0) {
                    $last_affiliation_node = $affiliation_nodes->item($affiliation_nodes->length - 1);
                    $last_affiliation_node->parentNode->insertBefore($new_affiliation_node, $last_affiliation_node->nextSibling);
                } else {
                    $node->parentNode->insertBefore($new_affiliation_node, $node->nextSibling);
                }

                if($DEBUG) print("Created new affiliation for author_id: $author_id, type: $type, value: " . ($new_affiliation[$type] ?? '') . "\n");
            }

            $updateMe = true;
        }
    }
}
// ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^


if( !$updateMe ) die( 'All OK in ' . $xmlFileOld . " !\r\n" );
echo 'Updating ' . $xmlFileOld . " ....\r\n";
if($dom->save($xmlFileNew) === false ) die( 'ERROR: could not save ' . $xmlFileNew . " !\r\n" );
echo 'Successfully saved as ' . $xmlFileNew . " !\r\n";



