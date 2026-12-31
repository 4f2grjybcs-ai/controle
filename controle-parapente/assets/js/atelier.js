/* Contrôle Parapente — espace atelier. */
( function () {
	'use strict';

	// Liste : toute la ligne est cliquable.
	document.querySelectorAll( '.cp-list tr[data-href]' ).forEach( function ( tr ) {
		tr.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a, input, label, button, select, .cp-col-check' ) ) {
				return;
			}
			window.location.href = tr.getAttribute( 'data-href' );
		} );
	} );

	// Onglets de la fiche (mémorisés dans l'URL : #client, #mesures…).
	var tabs = document.querySelectorAll( '.cp-tabs [data-tab]' );
	var panels = document.querySelectorAll( '.cp-panel' );
	var tabInput = document.getElementById( 'cp-tab' );

	function show( name ) {
		var exists = Array.prototype.some.call( panels, function ( p ) {
			return p.getAttribute( 'data-panel' ) === name;
		} );
		if ( ! exists ) {
			name = 'client';
		}
		tabs.forEach( function ( t ) {
			var on = t.getAttribute( 'data-tab' ) === name;
			t.classList.toggle( 'is-active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		panels.forEach( function ( p ) {
			p.hidden = p.getAttribute( 'data-panel' ) !== name;
		} );
		if ( tabInput ) {
			tabInput.value = name;
		}
		document.body.setAttribute( 'data-tab', name );
		if ( name === 'rapport' ) {
			var frame = document.querySelector( '.cp-report-frame' );
			if ( frame && ( ! frame.getAttribute( 'src' ) || reportStale ) ) {
				// Aperçu rechargé après chaque enregistrement.
				reportStale = false;
				frame.setAttribute( 'src', frame.getAttribute( 'data-src' ) + '&t=' + Date.now() );
			}
		}
	}

	if ( tabs.length ) {
		tabs.forEach( function ( t ) {
			t.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var name = t.getAttribute( 'data-tab' );
				history.replaceState( null, '', '#' + name );
				show( name );
			} );
		} );
		show( window.location.hash.replace( '#', '' ) || 'client' );
	}

	// Enregistrement automatique : chaque modification est enregistrée en arrière-plan, sans recharger la page.
	var form = document.getElementById( 'cp-fiche-form' );
	var reportStale = false;
	var readOnly = false; // fiche ouverte en lecture seule (verrou détenu par un autre poste)
	var goReadOnly = function () {};
	if ( form ) {
		var info = document.querySelector( '.cp-autosave' );
		var saveBtn = form.querySelector( '.cp-save-btn' );
		var statusBefore = document.getElementById( 'cp-status-before' );
		var DELAY = 1500;
		var dirty = false;
		var saving = false;
		var again = false;
		var timer = null;
		var retry = null;

		var setInfo = function ( state, text ) {
			if ( info ) {
				info.setAttribute( 'data-state', state );
				info.textContent = text;
			}
		};

		// Changement de statut à notifier : seul le bouton envoie l'e-mail au client.
		var needsNotify = function () {
			var status = form.querySelector( '[name="cp[status]"]' );
			var notify = form.querySelector( '[name="cp_notify"]' );
			return !! ( status && statusBefore && notify && notify.checked && status.value !== statusBefore.value );
		};
		var updateButton = function () {
			if ( saveBtn ) {
				saveBtn.textContent = saveBtn.getAttribute( needsNotify() ? 'data-label-notify' : 'data-label' );
			}
		};

		var setField = function ( name, value ) {
			var field = form.querySelector( '[name="cp[' + name + ']"]' );
			if ( field && field.value === '' && value ) {
				field.value = value;
			}
		};

		var save = function () {
			clearTimeout( timer );
			clearTimeout( retry );
			if ( readOnly ) {
				return;
			}
			if ( saving ) {
				again = true;
				return;
			}
			if ( ! dirty ) {
				return;
			}
			saving = true;
			dirty = false;
			setInfo( 'saving', 'Enregistrement…' );
			var body = new FormData( form );
			body.append( 'cp_ajax', '1' );
			fetch( form.getAttribute( 'action' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json().catch( function () {
						throw new Error( 'Session expirée : rechargez la page.' );
					} ).then( function ( json ) {
						if ( ! r.ok || ! json.success ) {
							var error = new Error( json && json.data && json.data.message ? json.data.message : 'Erreur ' + r.status );
							error.lock = json && json.data && json.data.locked ? json.data : null;
							throw error;
						}
						return json.data;
					} );
				} )
				.then( function ( data ) {
					var nonce = form.querySelector( '[name="cp_nonce"]' );
					if ( nonce && data.nonce ) {
						nonce.value = data.nonce;
					}
					var catalogWrap = document.querySelector( '.cp-catalog-wrap' );
					if ( catalogWrap && typeof data.catalog === 'string' && catalogWrap.innerHTML !== data.catalog ) {
						catalogWrap.innerHTML = data.catalog;
					}
					setField( 'next_date', data.next_date );
					setField( 'next_hours', data.next_hours );
					var pill = document.querySelector( '.cp-fiche-title .cp-pill' );
					if ( pill && data.status_label ) {
						pill.className = 'cp-pill cp-status-' + data.status;
						pill.textContent = data.status_label;
					}
					reportStale = true;
					setInfo( dirty ? 'pending' : 'saved', dirty ? 'Modifications en cours…' : '✓ Enregistré à ' + data.time );
				} )
				.catch( function ( err ) {
					if ( err && err.lock ) {
						// Un autre poste a pris la main : on passe en lecture seule sans rien écraser.
						goReadOnly( err.lock.by, err.lock.since, true );
						return;
					}
					dirty = true;
					setInfo( 'error', '⚠ ' + ( err && err.message ? err.message : 'Échec de l\'enregistrement' ) + ' — nouvel essai…' );
					retry = setTimeout( save, 8000 );
				} )
				.then( function () {
					saving = false;
					if ( again ) {
						again = false;
						save();
					}
				} );
		};

		var mark = function () {
			if ( readOnly ) {
				return;
			}
			dirty = true;
			setInfo( 'pending', 'Modifications en cours…' );
			updateButton();
			clearTimeout( timer );
			timer = setTimeout( save, DELAY );
		};

		form.addEventListener( 'input', mark );
		form.addEventListener( 'change', mark );
		form.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.cp-add-row, .cp-remove-row, .cp-all-ok, .cp-trim-copy, .cp-previous-results button, .cp-trim-add-group, .cp-trim-chip-del, .cp-trim-palette button, .cp-trim-slot, .cp-trim-align-btn, .cp-stepper button, .cp-trim-suggest, .cp-trim-reset' ) ) {
				// Laisser le script du calage mettre à jour les données avant d'enregistrer.
				setTimeout( mark, 0 );
			}
		} );
		// La palette de couleurs du calage est hors du formulaire.
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.cp-trim-palette button' ) ) {
				setTimeout( mark, 0 );
			}
		} );

		// Bouton « Enregistrer » : enregistrement immédiat sans rechargement,
		// sauf s'il faut prévenir le client d'un changement de statut (envoi classique).
		form.addEventListener( 'submit', function ( e ) {
			if ( needsNotify() ) {
				dirty = false;
				return;
			}
			e.preventDefault();
			dirty = true;
			save();
		} );

		// Enregistrer tout de suite et attendre la fin (utilisé avant une action sur la fiche côté serveur).
		window.cpSaveNow = function () {
			if ( readOnly ) {
				return Promise.resolve();
			}
			dirty = true;
			save();
			return new Promise( function ( resolve ) {
				var waited = 0;
				var check = setInterval( function () {
					waited += 200;
					if ( ( ! saving && ! dirty ) || waited > 15000 ) {
						clearInterval( check );
						resolve();
					}
				}, 200 );
			} );
		};

		// Ctrl/Cmd + S : enregistrer tout de suite.
		document.addEventListener( 'keydown', function ( e ) {
			if ( ( e.ctrlKey || e.metaKey ) && e.key === 's' ) {
				e.preventDefault();
				dirty = true;
				save();
			}
		} );

		// En quittant la page : dernier enregistrement envoyé en arrière-plan.
		var flush = function () {
			if ( dirty && ! saving && ! readOnly && navigator.sendBeacon ) {
				var body = new FormData( form );
				body.append( 'cp_ajax', '1' );
				if ( navigator.sendBeacon( form.getAttribute( 'action' ), body ) ) {
					dirty = false;
				}
			}
		};
		window.addEventListener( 'pagehide', flush );
		document.addEventListener( 'visibilitychange', function () {
			if ( document.visibilityState === 'hidden' && dirty ) {
				save();
			}
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( saving || ( dirty && ! navigator.sendBeacon ) ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );
	}

	// Verrou de fiche : une seule modification à la fois, sur un seul poste.
	if ( form && form.getAttribute( 'data-lock-token' ) ) {
		var banner = document.querySelector( '.cp-lock-banner' );
		var bannerText = banner ? banner.querySelector( '.cp-lock-text' ) : null;
		var takeBtn = banner ? banner.querySelector( '.cp-lock-take' ) : null;
		var info = document.querySelector( '.cp-autosave' );
		var lockCall = function ( action, extra ) {
			var body = new FormData();
			body.append( 'action', action );
			body.append( 'nonce', form.getAttribute( 'data-lock-nonce' ) );
			body.append( 'post_id', form.querySelector( '[name="cp_post_id"]' ).value );
			body.append( 'token', form.getAttribute( 'data-lock-token' ) );
			Object.keys( extra || {} ).forEach( function ( k ) {
				body.append( k, extra[ k ] );
			} );
			return body;
		};
		// Lecture seule : les blocs de saisie sont inactifs (l'onglet Rapport reste consultable).
		var setInert = function ( on ) {
			form.querySelectorAll( '.cp-card, .cp-savebar' ).forEach( function ( el ) {
				if ( ! el.closest( '[data-panel="rapport"]' ) ) {
					el.inert = on;
				}
			} );
			form.classList.toggle( 'is-readonly', on );
		};
		goReadOnly = function ( by, since, taken ) {
			readOnly = true;
			setInert( true );
			if ( banner ) {
				bannerText.textContent = ( taken ?
					'Un autre poste a pris la main sur cette fiche (' + ( by || 'autre utilisateur' ) + ', depuis ' + since + '). Vos dernières modifications non enregistrées ne l\'ont pas été.' :
					'Fiche ouverte sur un autre poste par ' + ( by || 'un autre utilisateur' ) + ' depuis ' + since + '. Vous la consultez en lecture seule.' );
				banner.hidden = false;
			}
			if ( info ) {
				info.setAttribute( 'data-state', 'error' );
				info.textContent = 'Lecture seule';
			}
		};
		// Fiche d'un autre contrôleur : consultation seule, sans verrou.
		var viewOnly = form.getAttribute( 'data-readonly' );
		if ( viewOnly ) {
			readOnly = true;
			setInert( true );
			if ( banner ) {
				bannerText.textContent = viewOnly;
				takeBtn.hidden = true;
				banner.hidden = false;
				banner.classList.add( 'is-view' );
			}
			if ( info ) {
				info.textContent = 'Consultation seule';
			}
		} else if ( form.getAttribute( 'data-lock-owner' ) !== '1' ) {
			goReadOnly( form.getAttribute( 'data-lock-by' ), form.getAttribute( 'data-lock-since' ), false );
		}
		// Le poste qui modifie renouvelle son verrou ; un poste en lecture seule regarde s'il est libéré.
		var ping = function () {
			fetch( form.getAttribute( 'data-ajax' ), { method: 'POST', body: lockCall( 'cp_lock_ping', readOnly ? { watch: '1' } : {} ), credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					if ( ! json || ! json.success ) {
						return;
					}
					if ( ! json.data.owner && ! readOnly ) {
						goReadOnly( json.data.by, json.data.since, true );
					} else if ( json.data.free && readOnly && bannerText ) {
						bannerText.textContent = 'La fiche est libre : rechargez la page pour la modifier avec les dernières données.';
						takeBtn.textContent = 'Recharger';
					}
				} )
				.catch( function () {} );
		};
		if ( ! viewOnly ) {
			setInterval( ping, 30000 );
		}
		if ( takeBtn ) {
			takeBtn.addEventListener( 'click', function () {
				takeBtn.disabled = true;
				fetch( form.getAttribute( 'data-ajax' ), { method: 'POST', body: lockCall( 'cp_lock_ping', { take: '1' } ), credentials: 'same-origin' } )
					.then( function () {
						window.location.reload();
					} );
			} );
		}
		window.addEventListener( 'pagehide', function () {
			if ( ! readOnly && ! viewOnly && navigator.sendBeacon ) {
				navigator.sendBeacon( form.getAttribute( 'data-ajax' ), lockCall( 'cp_lock_release' ) );
			}
		} );
	}

	// QR code de dépôt (affiche) : dessiné en SVG, téléchargeable en PNG.
	var qrBox = document.querySelector( '.cp-qr-code' );
	if ( qrBox && typeof window.qrcode === 'function' && qrBox.getAttribute( 'data-url' ) ) {
		var qr = window.qrcode( 0, 'M' );
		qr.addData( qrBox.getAttribute( 'data-url' ) );
		qr.make();
		qrBox.innerHTML = qr.createSvgTag( { cellSize: 8, margin: 2, scalable: true } );
		var png = document.querySelector( '.cp-qr-png' );
		if ( png ) {
			var n = qr.getModuleCount();
			var cell = 24;
			var canvas = document.createElement( 'canvas' );
			canvas.width = canvas.height = ( n + 8 ) * cell;
			var ctx = canvas.getContext( '2d' );
			ctx.fillStyle = '#fff';
			ctx.fillRect( 0, 0, canvas.width, canvas.height );
			ctx.fillStyle = '#000';
			for ( var y = 0; y < n; y++ ) {
				for ( var x = 0; x < n; x++ ) {
					if ( qr.isDark( y, x ) ) {
						ctx.fillRect( ( x + 4 ) * cell, ( y + 4 ) * cell, cell, cell );
					}
				}
			}
			png.href = canvas.toDataURL( 'image/png' );
		}
	}

	// Suppression : sélection multiple dans la liste, confirmation avant envoi.
	var bulk = document.querySelector( '.cp-bulk' );
	if ( bulk ) {
		var bar = bulk.querySelector( '.cp-bulk-bar' );
		var countEl = bulk.querySelector( '.cp-bulk-count' );
		var boxes = bulk.querySelectorAll( '.cp-check' );
		var refresh = function () {
			var n = bulk.querySelectorAll( '.cp-check:checked' ).length;
			bar.hidden = ! n;
			countEl.textContent = n + ( n > 1 ? ' contrôles sélectionnés' : ' contrôle sélectionné' );
			bulk.querySelectorAll( 'tbody tr' ).forEach( function ( tr ) {
				var box = tr.querySelector( '.cp-check' );
				tr.classList.toggle( 'is-selected', !! ( box && box.checked ) );
			} );
		};
		bulk.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'cp-check-all' ) ) {
				boxes.forEach( function ( b ) {
					b.checked = e.target.checked;
				} );
			}
			refresh();
		} );
	}
	document.querySelectorAll( '.cp-bulk, .cp-delete-fiche' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) {
			// Seule la suppression demande une confirmation.
			if ( f.classList.contains( 'cp-bulk' ) && ! ( e.submitter && e.submitter.value === 'bulk_delete' ) ) {
				return;
			}
			if ( ! window.confirm( f.getAttribute( 'data-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );

	// Copier le lien client.
	document.querySelectorAll( '.cp-copy' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var text = btn.getAttribute( 'data-copy' );
			var done = function () {
				var label = btn.textContent;
				btn.textContent = 'Lien copié ✓';
				setTimeout( function () {
					btn.textContent = label;
				}, 1800 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( text ).then( done, function () {
					window.prompt( 'Lien du rapport :', text );
				} );
			} else {
				window.prompt( 'Lien du rapport :', text );
			}
		} );
	} );

	// Le message de confirmation disparaît doucement.
	var toast = document.querySelector( '.cp-toast--ok' );
	if ( toast ) {
		setTimeout( function () {
			toast.classList.add( 'is-hiding' );
		}, 4000 );
	}
} )();
