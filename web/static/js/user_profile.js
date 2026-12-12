//function for hashing the password

function btnAdd_user_profiles() {
	// get the password that entering
	var password = document.getElementById('user_profil_password').value;

	if (password == '') {
		return;
	}
	// hash the password
	var hash_password = $.sha256(password);
	//	 alert(hash_password);
	//replace the password in to password feild
	document.getElementById('user_profil_password').value = hash_password;
}

//function for checking exist username

function check_username(name) {
	//   alert(name);

	$.ajax({
		type: 'POST',
		url: 'ajax_for_admin.php',
		data: 'username=' + name,
		cache: false,

		success: function(response) {
			$('#results_checkUsername').html(response);
		},
	});
}

// function for Conformation to Delete the user profile

function deleteItem(id) {
	if (confirm('Are you sure?')) {
		window.location.href = '../back_end/user_profiles.php?delete_id=' + id;
		// your deletion code
	}
	return false;
}

//function for visible to password when clicking ckeckbox

function Visible_password() {
	var password = document.getElementById('user_profil_password');

	if (password.type === 'password') {
		password.type = 'text';
	} else {
		password.type = 'password';
	}
}

// function for edit efficency set

function edit_efficency_set(set_id) {
	// alert(set_id);
	$('#modaleditefficency_set').modal('show');
	$.ajax({
		type: 'POST',
		url: 'ajax_for_admin.php',
		data: 'set_id=' + set_id,
		cache: false,

		success: function(response) {
			$('#results_checkset').html(response);
		},
	});
}
