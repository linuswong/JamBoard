/*
 * main.js: the small bits of JavaScript the skeleton needs.
 * Linked at the bottom of new-post.php and edit-profile.php with
 *     <script src="scripts/main.js"></script>
 * the same way our class pages link scripts/script.js.
 */


/*
 * New post page: show the event fields only when "Event" is picked.
 *
 * Same idea as show() on the class contact page:
 * check whether a radio button is .checked, then change .style.display.
 * It also turns "required" on for the event fields only when they're visible,
 * so the browser doesn't block a normal post for missing an event date.
 */
function showEventFields(){
	var eventFields = document.getElementById("eventFields");
	var isEvent = document.getElementById("typeEvent").checked;

	eventFields.hidden = !isEvent;
	eventFields.style.display = isEvent ? "" : "none";
	eventFields.disabled = !isEvent;

	// Every <input> inside the event fieldset (date, time, place, spots)
	var inputs = eventFields.getElementsByTagName("input");
	for(var i = 0; i < inputs.length; i++){
		inputs[i].required = isEvent;
	}
}


/*
 * Edit profile page: "+ Add another" copies the first instrument row,
 * so someone who plays guitar and sings can add both.
 */
function addInstrumentRow(){
	var rows = document.getElementById("instrumentRows");

	// cloneNode(true) copies the row AND everything inside it (labels, selects, options)
	var newRow = rows.firstElementChild.cloneNode(true);

	// Every id on a page has to be unique, so the copy needs new ones.
	// The first row uses instrument1 / level1, so the second gets instrument2 / level2, and so on.
	var number = rows.children.length + 1;
	var selects = newRow.getElementsByTagName("select");
	var labels = newRow.getElementsByTagName("label");

	for(var i = 0; i < selects.length; i++){
		// Regex: \d+$ means "the digits at the end", so "instrument1" becomes "instrument" + number
		var newId = selects[i].id.replace(/\d+$/, "") + number;
		selects[i].id = newId;
		labels[i].htmlFor = newId;     // htmlFor is how JavaScript sets a label's for="..."
		selects[i].selectedIndex = 0;  // start the copy back at the first option
	}

	// Extra instruments are optional, so only the first row stays required
	newRow.getElementsByTagName("select")[0].required = false;
	var star = newRow.getElementsByClassName("red")[0];
	if(star){
		star.remove();
	}

	rows.appendChild(newRow);
}
