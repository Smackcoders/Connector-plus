jQuery(document).ready(function () {
    const urlParams = new URLSearchParams(window.location.search);
    const code = urlParams.get("code");
  
    // If redirected from Zoho with the code
    if (code) {
      const data = {
        client_id: jQuery("#zoho_client_id").val(),
        client_secret: jQuery("#zoho_client_secret").val(),
        redirect_uri: jQuery("#zoho_redirect_uri").val(),
        region: jQuery("#zoho_region").val(),
        authorization_code: code,
      };
  
      console.log("Sending data to server:", data); // Debugging log here


      jQuery.ajax({
        url: smack_ccp_data.ajax_url,
        method: "POST",
        data: {
          action: "smack_ccp_save_credentials",
          securekey: smack_ccp_data.nonce,
          provider: "zoho",
          credential_name: "MAHA-ZOHO",
          provider_id: "1",
          client_id: data.client_id,
          client_secret: data.client_secret,
          redirect_uri: data.redirect_uri,
          region: data.region,
          authorization_code: data.authorization_code
        },

        success: function (response) {
          if (response.success) {
            alert("Zoho connected successfully.");
          } else {
            alert("Zoho connection failed: " + response.data.message);
          }
        }
      });
    }
  
    // First step: Get Zoho Auth URL
    jQuery("#connect-zoho-btn").on("click", function (e) {
      e.preventDefault();
  
      const clientId = jQuery("#zoho_client_id").val();
      const redirectUri = jQuery("#zoho_redirect_uri").val();
      const region = jQuery("#zoho_region").val();
  
      jQuery.ajax({
        url: smack_ccp_data.ajax_url,
        method: "POST",
        data: {
          action: "smack_ccp_generate_zoho_auth_url",
          securekey: smack_ccp_data.nonce,
          client_id: clientId,
          redirect_uri: redirectUri,
          region: 'in'
        },
        success: function (response) {
          if (response.success && response.data) {
            window.location.href = response.data.auth_url;
          } else {
            alert("Failed to generate Zoho Auth URL");
          }
        }
      });
    });
});
