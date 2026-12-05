(function (angular) {
  "use strict";

  angular.module("keyringTokens").component("keyringProfileSubmit", {
    bindings: { profileId: "<", onSave: "&" },
    templateUrl: "~/keyringTokens/keyringProfileSubmit.html",
    controller: function (crmApi4) {
      const ctrl = this;
      ctrl.ts = CRM.ts("keyring");

      ctrl.$onChanges = function () {
        const profileId = ctrl.profileId;
        ctrl.error = null;
        ctrl.usage = null;
        if (!profileId) {
          return;
        }
        crmApi4("KeyringProfile", "getUsage", { profileId: Number(profileId) }, 0).then(
          function (usage) {
            if (ctrl.profileId === profileId) {
              ctrl.usage = usage;
            }
          },
          function () {
            if (ctrl.profileId === profileId) {
              ctrl.error = ctrl.ts(
                "Could not load the number of active tokens. Reopen this profile to try again.",
              );
            }
          },
        );
      };
    },
  });
})(angular);
