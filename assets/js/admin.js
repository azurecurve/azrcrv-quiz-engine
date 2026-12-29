( function () {
	'use strict';

	// The confirm() on the Quizzes tab's Delete link is set inline via
	// onclick on the anchor itself (see includes/tab-quizzes.php) and
	// needs nothing here.

	// The Language field is meaningless for Foreign Language Learning
	// quizzes (Learning PRD s5) - there's no typed input for a special-
	// character row to help with - so it's hidden on the upload form
	// whenever that type is selected, and shown again for the other two
	// types. Purely cosmetic: the server never saves/reads language meta
	// for a 'learning' quiz regardless of what this field shows.
	var typeSelect  = document.getElementById( 'quiz-type' );
	var languageRow = document.getElementById( 'quiz-language-row' );

	if ( typeSelect && languageRow ) {

		var toggleLanguageRow = function () {
			languageRow.style.display = ( 'learning' === typeSelect.value ) ? 'none' : '';
		};

		typeSelect.addEventListener( 'change', toggleLanguageRow );
		toggleLanguageRow();
	}

} )();
