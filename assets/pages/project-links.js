/* Progressive editor enhancement; the ID inputs work without this script. */
(function () {
	'use strict';
	if ( ! window.wp || ! wp.apiFetch ) {
		return;
	}
	document.querySelectorAll( '.rq-link-admin' ).forEach( function ( panel ) {
		const picker = panel.querySelector( '.rq-link-search' );
		const search = picker.querySelector( 'input' );
		const status = panel.querySelector( '.rq-link-status' );
		const matches = panel.querySelector( '.rq-link-matches' );
		const ids = panel.querySelector( '.rq-link-ids' );
		const product = panel.dataset.rqLinkKind === 'product';
		let request = 0;
		let timer;
		picker.hidden = false;

		function add( id ) {
			const selected = new Set( ids.value.split( /[\s,،]+/ ).filter( function ( value ) {
				return /^[0-9]{1,12}$/.test( value ) && Number( value ) > 0;
			} ).map( Number ) );
			if ( selected.has( id ) ) {
				status.textContent = panel.dataset.existing;
			} else if ( selected.size >= 6 ) {
				status.textContent = panel.dataset.full;
			} else {
				selected.add( id );
				ids.value = Array.from( selected ).join( ', ' );
				ids.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				status.textContent = panel.dataset.added;
			}
			matches.replaceChildren();
			search.value = '';
			search.focus();
		}

		search.addEventListener( 'input', function () {
			const token = ++request;
			const q = search.value.trim().slice( 0, 80 );
			clearTimeout( timer );
			status.textContent = '';
			matches.replaceChildren();
			if ( q.length < 2 ) {
				return;
			}
			status.textContent = panel.dataset.searching;
			timer = setTimeout( function () {
				const path = ( product ? '/wc/store/v1/products?per_page=6&catalog_visibility=catalog' : '/wp/v2/pages?per_page=6&status=publish&_fields=id,title,content.protected' ) + '&search=' + encodeURIComponent( q );
				wp.apiFetch( { path: path } ).then( function ( results ) {
					if ( token !== request ) {
						return;
					}
					if ( ! Array.isArray( results ) ) {
						status.textContent = panel.dataset.error;
						return;
					}
					results.slice( 0, 6 ).forEach( function ( item ) {
						if ( ! Number.isSafeInteger( item.id ) || item.id <= 0 || item.id === Number( panel.dataset.project ) ) {
							return;
						}
						if ( ! product && item.content && item.content.protected ) {
							return;
						}
						const title = product ? item.name : item.title && item.title.rendered;
						if ( typeof title !== 'string' || ! title.trim() ) {
							return;
						}
						const entry = document.createElement( 'li' );
						const button = document.createElement( 'button' );
						button.type = 'button';
						button.className = 'button button-small';
						button.textContent = title + ' (#' + item.id + ')';
						button.addEventListener( 'click', function () { add( item.id ); } );
						entry.append( button );
						matches.append( entry );
					} );
					status.textContent = matches.childElementCount ? '' : panel.dataset.empty;
				} ).catch( function () {
					if ( token === request ) {
						status.textContent = panel.dataset.error;
					}
				} );
			}, 260 );
		} );
	} );
}());
