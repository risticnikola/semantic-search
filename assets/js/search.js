/* global ttSearch */
( function () {
	'use strict';

	document.querySelectorAll( '.tt-search' ).forEach( initWidget );

	function initWidget( widget ) {
		const form    = widget.querySelector( '.tt-search__form' );
		const input   = widget.querySelector( '.tt-search__input' );
		const status  = widget.querySelector( '.tt-search__status' );
		const results = widget.querySelector( '.tt-search__results' );
		const limit   = parseInt( widget.dataset.limit, 10 ) || 10;

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();

			const query = input.value.trim();
			if ( ! query ) return;

			runSearch( query, limit, { status, results } );
		} );
	}

	async function runSearch( query, limit, els ) {
		setStatus( els, ttSearch.i18n.searching );
		clearResults( els );

		const url = new URL( ttSearch.endpoint );
		url.searchParams.set( 'q', query );
		url.searchParams.set( 'limit', limit );

		try {
			const res  = await fetch( url.toString(), { headers: { Accept: 'application/json' } } );
			const data = await res.json();

			if ( ! res.ok ) {
				setStatus( els, data.message || ttSearch.i18n.error );
				return;
			}

			if ( ! data.results || data.results.length === 0 ) {
				setStatus( els, ttSearch.i18n.no_results );
				return;
			}

			clearStatus( els );
			renderResults( els, data.results );
		} catch {
			setStatus( els, ttSearch.i18n.error );
		}
	}

	function renderResults( els, results ) {
		const fragment = document.createDocumentFragment();

		results.forEach( function ( product ) {
			const li    = document.createElement( 'li' );
			li.className = 'tt-search__result';

			const score = Math.round( product.score * 100 );

			li.innerHTML =
				'<a class="tt-search__result-link" href="' + escAttr( product.url ) + '">' +
					'<span class="tt-search__result-title">' + escHtml( product.title ) + '</span>' +
					'<span class="tt-search__result-excerpt">' + escHtml( product.excerpt ) + '</span>' +
					'<span class="tt-search__result-score" aria-label="Relevance score">' + score + '% match</span>' +
				'</a>';

			fragment.appendChild( li );
		} );

		els.results.appendChild( fragment );
		els.results.hidden = false;
	}

	function setStatus( els, message ) {
		els.status.textContent = message;
		els.status.hidden      = false;
	}

	function clearStatus( els ) {
		els.status.textContent = '';
		els.status.hidden      = true;
	}

	function clearResults( els ) {
		els.results.innerHTML = '';
		els.results.hidden    = true;
	}

	function escHtml( str ) {
		const d  = document.createElement( 'div' );
		d.textContent = str;
		return d.innerHTML;
	}

	function escAttr( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#39;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}
} )();
