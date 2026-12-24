(function () {
	'use strict';

	function revealWebShareButtons() {
		if ( typeof navigator.share !== 'function' ) {
			return;
		}

		var items = document.querySelectorAll( '.dpessr-icon-web-share[hidden]' );
		for ( var i = 0; i < items.length; i++ ) {
			items[i].removeAttribute( 'hidden' );
		}
	}

	function fallbackCopyText( text ) {
		var textarea = document.createElement( 'textarea' );
		textarea.value = text;
		textarea.setAttribute( 'readonly', '' );
		textarea.style.position = 'fixed';
		textarea.style.top = '-9999px';
		textarea.style.left = '-9999px';
		document.body.appendChild( textarea );

		var selection = document.getSelection ? document.getSelection() : null;
		var selected  = selection && selection.rangeCount > 0 ? selection.getRangeAt( 0 ) : false;
		textarea.select();

		var copied = false;
		try {
			copied = document.execCommand( 'copy' );
		} catch ( err ) {
			copied = false;
		}

		document.body.removeChild( textarea );
		if ( selected && selection ) {
			selection.removeAllRanges();
			selection.addRange( selected );
		}

		return copied;
	}

	function showCopiedFeedback( button ) {
		var wrapper = button.closest( '.dpessr-icon-copy-link' );
		if ( ! wrapper ) {
			return;
		}

		var feedback = wrapper.querySelector( '.dpessr-copy-feedback' );
		var label    = button.getAttribute( 'data-copied-label' ) || 'Link copied!';

		if ( feedback ) {
			feedback.textContent = label;
		}

		wrapper.classList.add( 'is-copied' );

		if ( wrapper._dpessrTimer ) {
			clearTimeout( wrapper._dpessrTimer );
		}

		wrapper._dpessrTimer = setTimeout( function () {
			wrapper.classList.remove( 'is-copied' );
			if ( feedback ) {
				feedback.textContent = '';
			}
		}, 2000 );
	}

	function handleCopyClick( button ) {
		var url = button.getAttribute( 'data-url' );
		if ( ! url ) {
			return;
		}

		if ( navigator.clipboard && typeof navigator.clipboard.writeText === 'function' ) {
			navigator.clipboard.writeText( url ).then(
				function () {
					showCopiedFeedback( button );
				},
				function () {
					if ( fallbackCopyText( url ) ) {
						showCopiedFeedback( button );
					}
				}
			);
			return;
		}

		if ( fallbackCopyText( url ) ) {
			showCopiedFeedback( button );
		}
	}

	function handleWebShareClick( button ) {
		if ( typeof navigator.share !== 'function' ) {
			return;
		}

		var url   = button.getAttribute( 'data-url' ) || window.location.href;
		var title = button.getAttribute( 'data-title' ) || document.title;

		navigator.share( { title: title, url: url } ).catch( function () {
			// Ignore AbortError or user-dismissed share dialogs cleanly.
		} );
	}

	function init() {
		revealWebShareButtons();

		document.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}

			var copyButton = event.target.closest( '.dpessr-copy-link' );
			if ( copyButton ) {
				handleCopyClick( copyButton );
				return;
			}

			var shareButton = event.target.closest( '.dpessr-web-share' );
			if ( shareButton ) {
				handleWebShareClick( shareButton );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
})();
