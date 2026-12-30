/* Update Advisor: ask Claude for a summary of one update. */
( function () {
	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) { node.className = cls; }
		if ( text ) { node.textContent = text; }
		return node;
	}
	function list( title, items ) {
		var wrap = document.createDocumentFragment();
		if ( ! items || ! items.length ) { return wrap; }
		wrap.appendChild( el( 'p', 'wpua-label', title ) );
		var ul = el( 'ul' );
		items.forEach( function ( item ) { ul.appendChild( el( 'li', '', item ) ); } );
		wrap.appendChild( ul );
		return wrap;
	}
	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '.wpua-explain' );
		if ( ! button ) { return; }
		var card = button.closest( '.wpua-card' );
		var box = card.querySelector( '.wpua-ai' );
		var L = wpuaData.labels;
		button.disabled = true;
		box.textContent = wpuaData.working;
		var body = new URLSearchParams( { action: 'wpua_explain', nonce: wpuaData.nonce, plugin: card.dataset.plugin } );
		fetch( wpuaData.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				box.textContent = '';
				if ( ! res.success ) { box.appendChild( el( 'p', 'wpua-error', ( res.data && res.data.message ) || wpuaData.failed ) ); return; }
				var d = res.data;
				var head = el( 'p' );
				head.appendChild( el( 'span', 'wpua-badge wpua-' + d.risk, L.risk[ d.risk ] ) );
				if ( d.security ) { head.appendChild( el( 'span', 'wpua-badge wpua-security', L.security ) ); }
				box.appendChild( head );
				box.appendChild( el( 'p', 'wpua-summary', d.summary ) );
				box.appendChild( list( L.breaking, d.breaking ) );
				box.appendChild( list( L.test, d.test ) );
				box.classList.add( 'wpua-ai-done' );
			} )
			.catch( function () { box.textContent = wpuaData.failed; } )
			.finally( function () { button.disabled = false; } );
	} );
} )();
