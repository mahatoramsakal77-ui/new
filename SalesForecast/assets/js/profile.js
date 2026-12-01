$(document).ready(function () {

  // ===================================================
  // Edit Profile Submit
  // ===================================================

  $(document).on("submit", "#editProfileForm", function (e) {
    e.preventDefault();

    $.ajax({
      url: "../ajax/update-profile.php",

      type: "POST",

      data: $(this).serialize(),

      dataType: "json",

      success: function (response) {
        if (response && response.status === "success") {
          Swal.fire({
            icon: "success",
            title: "Updated",
            text: response.message,
            timer: 1800,
            showConfirmButton: false,
          }).then(function () {
            location.reload();
          });
        } else {
          Swal.fire({
            icon: "error",
            title: "Error",
            text: response.message,
          });
        }
      },

      error: function (xhr) {
        console.log(xhr.responseText);
        Swal.fire({
          icon: "error",
          title: "Error",
          text: "Something went wrong. Please try again.",
        });
      },
    });
  });

  // ===================================================
  // Live Preview Selected Photo
  // ===================================================

  $(document).on("change", "#profileImageInput", function () {
    const file = this.files[0];
    const fileName = file ? file.name : "No photo selected";

    $("#profileImageFileName").text(fileName);

    if (file) {
      const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp",
        "image/gif"
      ];

      if (!allowedTypes.includes(file.type)) {
        Swal.fire({
          icon: "warning",
          title: "Invalid Photo",
          text: "Please choose a JPG, PNG, WEBP or GIF image."
        });
        this.value = "";
        $("#profileImageFileName").text("No photo selected");
        return;
      }

      if (file.size > 2 * 1024 * 1024) {
        Swal.fire({
          icon: "warning",
          title: "Photo Too Large",
          text: "Please choose a smaller photo and try again."
        });
        this.value = "";
        $("#profileImageFileName").text("No photo selected");
        return;
      }

      const reader = new FileReader();

      reader.onload = function (e) {
        $("#photoPreview").attr("src", e.target.result);
      };

      reader.readAsDataURL(file);
    }
  });

  // ===================================================
  // Change Photo Submit
  // ===================================================

  $(document).on("submit", "#changePhotoForm", function (e) {
    e.preventDefault();

    const form = this;
    const submitButton = $(form).find('button[type="submit"]');

    if (!form.querySelector('[name="profile_image"]')?.files?.length) {
      Swal.fire({
        icon: "warning",
        title: "Choose a Photo",
        text: "Please select a profile photo before uploading."
      });
      return;
    }

    const formData = new FormData(form);
    submitButton.prop("disabled", true).text("Uploading...");

    $.ajax({
      url: "../ajax/update-profile-photo.php",

      type: "POST",

      data: formData,

      contentType: false,

      processData: false,

      dataType: "json",

      success: function (response) {
        if (response.status === "success") {
          $("#profileAvatarPreview").attr("src", response.image);

          Swal.fire({
            icon: "success",
            title: "Success",
            text: response.message,
            timer: 1800,
            showConfirmButton: false,
          }).then(function () {
            location.reload();
          });
        } else {
          submitButton.prop("disabled", false).text("Upload Photo");
          Swal.fire({
            icon: "error",
            title: "Upload Failed",
            text: response?.message || "We couldn't update your photo. Please try again.",
          });
        }
      },

      error: function (xhr) {
        submitButton.prop("disabled", false).text("Upload Photo");
        let message = "We couldn't update your photo. Please try again.";
        if (xhr.responseJSON && xhr.responseJSON.message) {
          message = xhr.responseJSON.message;
        } else if (xhr.responseText) {
          try {
            const parsed = JSON.parse(xhr.responseText);
            if (parsed.message) message = parsed.message;
          } catch (e) {
            console.error("Profile photo upload response:", xhr.responseText);
          }
        }
        Swal.fire({
          icon: "error",
          title: "Upload Failed",
          text: message,
        });
      },
    });
  });

});
