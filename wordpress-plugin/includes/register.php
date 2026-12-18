<?php
/**
 * Reads a register spreadsheet (.xlsx) and turns it into the dashboard's data.
 * Plain PHP (ZipArchive + SimpleXML) so it can be tested without WordPress.
 * Mirrors source/build_dashboard.py.
 */

if ( ! function_exists( 'gudt_xlsx_rows' ) ) {

	/** Rows of the "Register" sheet (or the first sheet) as arrays of cell strings. */
	function gudt_xlsx_rows( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			throw new RuntimeException( 'The file is not a readable .xlsx spreadsheet.' );
		}
		// the default SpreadsheetML namespace is dropped before parsing so plain element access works
		$plain = function ( $xml ) {
			return simplexml_load_string( preg_replace( '/\sxmlns="[^"]*"/', '', $xml, 1 ) );
		};

		// shared strings (rich text runs joined)
		$strings = array();
		$xml     = $zip->getFromName( 'xl/sharedStrings.xml' );
		if ( false !== $xml ) {
			$sst = $plain( $xml );
			foreach ( $sst->si as $si ) {
				$t = '';
				foreach ( $si->xpath( './/*[local-name()="t"]' ) as $node ) {
					$t .= (string) $node;
				}
				$strings[] = $t;
			}
		}

		// find the sheet called "Register", else the first sheet
		$wb      = $plain( $zip->getFromName( 'xl/workbook.xml' ) );
		$rels    = simplexml_load_string( $zip->getFromName( 'xl/_rels/workbook.xml.rels' ) );
		$targets = array();
		foreach ( $rels->children() as $rel ) {
			$targets[ (string) $rel['Id'] ] = (string) $rel['Target'];
		}
		$sheet_path = null;
		foreach ( $wb->sheets->sheet as $sheet ) {
			$rid    = (string) $sheet->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' )['id'];
			$target = isset( $targets[ $rid ] ) ? $targets[ $rid ] : null;
			if ( ! $target ) {
				continue;
			}
			$target = ltrim( preg_replace( '#^/?xl/#', '', $target ), '/' );
			if ( null === $sheet_path ) {
				$sheet_path = 'xl/' . $target;
			}
			if ( 'register' === strtolower( trim( (string) $sheet['name'] ) ) ) {
				$sheet_path = 'xl/' . $target;
				break;
			}
		}
		$sx = $sheet_path ? $zip->getFromName( $sheet_path ) : false;
		$zip->close();
		if ( false === $sx ) {
			throw new RuntimeException( 'No worksheet found in the spreadsheet.' );
		}

		$ws   = $plain( $sx );
		$rows = array();
		foreach ( $ws->sheetData->row as $row ) {
			$cells = array();
			foreach ( $row->c as $c ) {
				$ref   = (string) $c['r'];
				$col   = gudt_col_index( preg_replace( '/\d+/', '', $ref ) );
				$type  = (string) $c['t'];
				$value = '';
				if ( 's' === $type ) {
					$value = isset( $strings[ (int) $c->v ] ) ? $strings[ (int) $c->v ] : '';
				} elseif ( 'inlineStr' === $type ) {
					foreach ( $c->xpath( './/*[local-name()="t"]' ) as $node ) {
						$value .= (string) $node;
					}
				} else {
					$value = isset( $c->v ) ? (string) $c->v : '';
				}
				$cells[ $col ] = $value;
			}
			if ( $cells ) {
				$max  = max( array_keys( $cells ) );
				$line = array_fill( 0, $max + 1, '' );
				foreach ( $cells as $i => $v ) {
					$line[ $i ] = $v;
				}
				$rows[ (int) $row['r'] ] = $line;
			}
		}
		ksort( $rows );
		return array_values( $rows );
	}

	function gudt_col_index( $letters ) {
		$n = 0;
		foreach ( str_split( strtoupper( $letters ) ) as $ch ) {
			$n = $n * 26 + ( ord( $ch ) - 64 );
		}
		return $n - 1;
	}

	/** "Fidelity 8" / "Imaginary 3" -> side + value, for row 0-3 (A-D). */
	function gudt_parse_score( $text, $row ) {
		static $stems = array( array( 'imagin', 'fidel' ), array( 'cyber', 'physic' ), array( 'simul', 'proced' ), array( 'open', 'engag' ) );
		$s = strtolower( trim( (string) $text ) );
		if ( '' === $s || ! preg_match( '/(\d+)/', $s, $m ) ) {
			return null;
		}
		$v = (int) $m[1];
		if ( $v < 1 || $v > 8 ) {
			return null;
		}
		if ( false !== strpos( $s, $stems[ $row ][0] ) ) {
			$side = 'L';
		} elseif ( false !== strpos( $s, $stems[ $row ][1] ) ) {
			$side = 'R';
		} else {
			return null;
		}
		return array( 'side' => $side, 'value' => $v, 'label' => trim( (string) $text ) );
	}

	/** Earliest past year in a text (ignores future targets such as "Master Plan 2047"). */
	function gudt_first_year( $text ) {
		if ( ! preg_match_all( '/(?:19|20)\d{2}/', (string) $text, $m ) ) {
			return null;
		}
		$now   = (int) gmdate( 'Y' );
		$years = array_filter( array_map( 'intval', $m[0] ), function ( $y ) use ( $now ) { return $y <= $now; } );
		return $years ? min( $years ) : null;
	}

	/** Register rows -> dashboard data (same shape as build_dashboard.py). */
	function gudt_register_data( $rows, $options = array() ) {
		$head = array_map( function ( $h ) { return strtolower( trim( (string) $h ) ); }, array_shift( $rows ) );
		$col  = function () use ( $head ) {
			foreach ( func_get_args() as $name ) {
				foreach ( $head as $i => $h ) {
					if ( 0 === strpos( $h, $name ) ) {
						return $i;
					}
				}
			}
			return null;
		};
		$c_name   = $col( 'project' );
		$c_place  = $col( 'city' );
		$c_short  = $col( 'short name', 'shortname' );
		$c_date   = $col( 'launched' );
		$c_link   = $col( 'source link', 'link', 'url' );
		$c_status = $col( 'status' );
		$c_source = $col( 'score source' );
		$c_colour = $col( 'colour', 'color' );
		if ( null === $c_name ) {
			throw new RuntimeException( 'No "Project / Platform Name" column found in the first row.' );
		}
		$get = function ( $r, $i ) { return ( null !== $i && isset( $r[ $i ] ) ) ? trim( (string) $r[ $i ] ) : ''; };

		$projects = array();
		$total    = 0;
		foreach ( $rows as $r ) {
			$name = $get( $r, $c_name );
			if ( '' === $name ) {
				continue;
			}
			$total++;
			$scores = array();
			$any    = false;
			for ( $i = 0; $i < 4; $i++ ) {
				$scores[ $i ] = gudt_parse_score( isset( $r[ $i ] ) ? $r[ $i ] : '', $i );
				$any          = $any || $scores[ $i ];
			}
			if ( ! $any ) {
				continue;
			}
			$short  = $get( $r, $c_short );
			$short  = '' !== $short ? $short : ( '' !== $get( $r, $c_place ) ? $get( $r, $c_place ) : $name );
			$link   = $get( $r, $c_link );
			$colour = $get( $r, $c_colour );
			$projects[] = array(
				'name'   => $name,
				'short'  => $short,
				'year'   => gudt_first_year( $get( $r, $c_date ) ),
				'link'   => preg_match( '#^https?://#i', $link ) ? $link : '',
				'status' => $get( $r, $c_status ),
				'scores' => $scores,
				'source' => $get( $r, $c_source ),
				'colour' => preg_match( '/^#[0-9a-f]{6}$/i', $colour ) ? $colour : '',
			);
		}
		usort(
			$projects,
			function ( $a, $b ) {
				$ya = null === $a['year'] ? 9999 : $a['year'];
				$yb = null === $b['year'] ? 9999 : $b['year'];
				return $ya !== $yb ? $ya - $yb : strcmp( strtolower( $a['short'] ), strtolower( $b['short'] ) );
			}
		);
		$seen = array_count_values( array_column( $projects, 'short' ) );
		foreach ( $projects as &$p ) {
			if ( $seen[ $p['short'] ] > 1 ) {
				$p['short'] = $p['short'] . ' – ' . $p['name'];
			}
		}
		unset( $p );

		return array_merge(
			array(
				'projects'   => $projects,
				'total'      => $total,
				'updated'    => gmdate( 'j F Y' ),
				'showLabels' => false,
				'title'      => 'A Building Block for Gamified Urban Digital Twins',
				'key'        => '3D GIS, CIMs, UDTs>',
				'noun'       => 'projects',
			),
			$options
		);
	}

	/** Dashboard page = template with the data dropped in (safe inside <script>). */
	function gudt_render_dashboard( $template, $data ) {
		$json = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
		return str_replace( '/*__DATA__*/null', $json, $template );
	}
}
