const description = document.getElementById("description");
const characterCount = document.getElementById("characterCount");

function updateCharacterCount() {
    characterCount.innerHTML = description.value.length + " / 500 characters";
    if (description.value === "") { // no error if the user hasn't typed an explanation yet
        document.getElementById("description_err").innerHTML = "";
    } else if (description.value.trim().length > 500) { // minimum check not needed
        document.getElementById("description_err").innerHTML = "description cannot exceed 500 characters";
    } else {
        document.getElementById("description_err").innerHTML = "";
    }
}

updateCharacterCount();
description.addEventListener("input", updateCharacterCount)