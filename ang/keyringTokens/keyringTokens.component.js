(function (angular, $, _) {
  "use strict";

  angular.module("keyringTokens").component("keyringTokens", {
    bindings: { contactId: "<", editTokenId: "<" },
    templateUrl: "~/keyringTokens/keyringTokens.html",
    controller: function ($element, $timeout, $filter, crmApi4) {
      const ts = (this.ts = CRM.ts("keyring")),
        ctrl = this;

      this.tokens = [];
      this.profiles = [];
      this.loading = true;
      this.error = null;
      this.announcement = "";
      this.plaintext = null;
      this.showForm = false;
      this.canAdminister = CRM.checkPerm("administer keyring tokens");
      this.form = {};

      function issueForm() {
        return {
          label: "",
          source: "profile",
          profileId: null,
          permissions: [],
          mode: "enforce",
          expiresAt: "",
        };
      }

      this.$onInit = function () {
        ctrl.ownerId = Number(ctrl.contactId === undefined ? CRM.config.cid : ctrl.contactId);
        if (!Number.isSafeInteger(ctrl.ownerId) || ctrl.ownerId < 1) {
          ctrl.ownerId = null;
          ctrl.loading = false;
          ctrl.error = ts("Select a valid user account.");
          return;
        }
        ctrl.reload(ctrl.editTokenId);
        crmApi4("KeyringProfile", "get", { select: ["id", "name"], orderBy: { name: "ASC" } }).then(
          function (profiles) {
            ctrl.profiles = profiles;
          },
          function () {
            ctrl.error = ts("Could not load permission profiles.");
          },
        );
        if (ctrl.canAdminister) {
          crmApi4(
            "KeyringProfile",
            "getFields",
            {
              action: "update",
              select: ["options"],
              where: [["name", "=", "permissions"]],
              loadOptions: ["id", "label"],
            },
            0,
          ).then(
            function (field) {
              ctrl.permissionOptions = field.options.map((option) => ({
                id: option.id,
                text: option.label,
              }));
              ctrl.setPermissionOptions();
            },
            function () {
              ctrl.error = ts("Could not load permissions.");
            },
          );
        }
      };

      this.reload = function (editTokenId) {
        ctrl.loading = true;
        return crmApi4("KeyringToken", "get", {
          select: [
            "id",
            "label",
            "token_prefix",
            "profile_id",
            "profile_id.name",
            "permissions",
            "mode:label",
            "expires_at",
            "report_deadline",
            "last_used_at",
            "revoked_at",
            "state",
            "state:label",
          ],
          where: [["contact_id", "=", ctrl.ownerId]],
          orderBy: { created_date: "DESC" },
        }).then(
          function (tokens) {
            ctrl.tokens = tokens;
            ctrl.loading = false;
            if (editTokenId && ctrl.canAdminister) {
              const token = tokens.find((item) => Number(item.id) === Number(editTokenId));
              if (token) {
                ctrl.editPermissions(token);
              } else {
                ctrl.error = ts("Could not find this token on the account.");
              }
            }
            return tokens;
          },
          function (failure) {
            ctrl.error = (failure && failure.error_message) || ts("Could not load tokens.");
            ctrl.loading = false;
          },
        );
      };

      // The state is the server's: it knows the site timezone and it is the
      // same verdict the authentication path applies.
      this.state = function (token) {
        return token.state;
      };

      this.stateLabel = function (token) {
        return token["state:label"];
      };

      const deadlineFormat = new Intl.DateTimeFormat(undefined, {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "numeric",
        minute: "2-digit",
        second: "2-digit",
        timeZoneName: "short",
      });
      this.expiryDate = function (token) {
        if (token.report_deadline !== null && token.report_deadline !== undefined) {
          return deadlineFormat.format(new Date(Number(token.report_deadline) * 1000));
        }
        return token.expires_at ? token.expires_at.substring(0, 10) : "";
      };

      this.setPermissionOptions = function () {
        if (!ctrl.permissionOptions) {
          return;
        }
        const existing = (ctrl.editing && ctrl.editing.permissions) || [];
        const missing = existing.filter(
          (id) => !ctrl.permissionOptions.some((option) => option.id === id),
        );
        ctrl.availablePermissions = ctrl.permissionOptions.concat(
          missing.map((id) => ({ id, text: id })),
        );
      };

      this.toggleForm = function () {
        ctrl.showForm = !ctrl.showForm || !!ctrl.editing;
        ctrl.editing = null;
        ctrl.form = issueForm();
        ctrl.setPermissionOptions();
        ctrl.error = null;
      };

      this.closeForm = function () {
        ctrl.showForm = false;
        ctrl.editing = null;
        ctrl.error = null;
      };

      this.editPermissions = function (token) {
        ctrl.editing = token;
        ctrl.form = {
          source: token.profile_id ? "profile" : "direct",
          profileId: token.profile_id,
          permissions: (token.permissions || []).slice(),
        };
        ctrl.setPermissionOptions();
        ctrl.showForm = true;
        ctrl.error = null;
        $timeout(function () {
          $element[0].querySelector("#keyring-source").focus();
        });
      };

      this.validScope = function () {
        return ctrl.form.source === "profile"
          ? !!ctrl.form.profileId
          : ctrl.canAdminister && !!ctrl.permissionOptions;
      };

      this.saveScope = function () {
        if (!ctrl.canAdminister || ctrl.issuing || !ctrl.validScope()) {
          return;
        }
        const direct = ctrl.form.source === "direct";
        ctrl.issuing = true;
        ctrl.error = null;
        crmApi4("KeyringToken", "update", {
          where: [["id", "=", ctrl.editing.id]],
          values: direct
            ? { permissions: ctrl.form.permissions || [] }
            : { profile_id: ctrl.form.profileId },
        }).then(
          function () {
            ctrl.issuing = false;
            ctrl.closeForm();
            ctrl.announcement = ts("Token permissions updated.");
            return ctrl.reload();
          },
          function (failure) {
            ctrl.issuing = false;
            ctrl.error =
              (failure && failure.error_message) || ts("Could not update token permissions.");
          },
        );
      };

      this.onIssueKey = function (event) {
        if (
          event.key === "Enter" &&
          ["keyring-label", "keyring-expires"].includes(event.target.id)
        ) {
          event.preventDefault();
          ctrl.issue();
        }
      };

      this.issue = function () {
        if (ctrl.editing || ctrl.issuing || !ctrl.form.label || !ctrl.validScope()) {
          return;
        }
        ctrl.error = null;
        ctrl.issuing = true;
        const params = {
          contactId: ctrl.ownerId,
          label: ctrl.form.label,
          mode: ctrl.form.mode,
          expiresAt: ctrl.form.expiresAt
            ? $filter("date")(ctrl.form.expiresAt, "yyyy-MM-dd")
            : null,
        };
        if (ctrl.form.source === "profile") {
          params.profileId = ctrl.form.profileId;
        } else {
          params.permissions = ctrl.form.permissions || [];
        }
        crmApi4("KeyringToken", "create", params).then(
          function (created) {
            ctrl.issuing = false;
            ctrl.plaintext = created[0].token;
            ctrl.announcement = ts("Token created. Copy it now: it is not shown again.");
            ctrl.showForm = false;
            ctrl.form = issueForm();
            $timeout(function () {
              const block = $element[0].querySelector(".keyring-plaintext");
              if (block) {
                block.focus();
              }
            });
            return ctrl.reload();
          },
          function (failure) {
            ctrl.issuing = false;
            ctrl.error = (failure && failure.error_message) || ts("Could not create the token.");
          },
        );
      };

      this.copy = function () {
        if (!ctrl.plaintext || !navigator.clipboard) {
          ctrl.announcement = ts(
            "Copying is not available here; select the token and copy it by hand.",
          );
          return;
        }
        navigator.clipboard.writeText(ctrl.plaintext).then(
          function () {
            $timeout(function () {
              ctrl.announcement = ts("Token copied to the clipboard.");
            });
          },
          function () {
            $timeout(function () {
              ctrl.announcement = ts("Copying failed; select the token and copy it by hand.");
            });
          },
        );
      };

      this.dismiss = function () {
        ctrl.plaintext = null;
        ctrl.announcement = ts("Token hidden.");
      };

      this.revoke = function (token) {
        // CRM.ts substitutes placeholders raw and CRM.confirm inserts the
        // message with .html(), so a label is markup unless it is escaped.
        CRM.confirm({
          title: ts("Revoke token"),
          message: ts(
            'Revoke the token "%1"? Any client still using it stops working immediately.',
            {
              1: _.escape(token.label),
            },
          ),
        }).on("crmConfirm:yes", function () {
          crmApi4("KeyringToken", "revoke", { where: [["id", "=", token.id]] }).then(
            function () {
              $timeout(function () {
                ctrl.announcement = ts('Token "%1" revoked.', { 1: token.label });
              });
              return ctrl.reload();
            },
            function (failure) {
              $timeout(function () {
                ctrl.error =
                  (failure && failure.error_message) || ts("Could not revoke the token.");
              });
            },
          );
        });
      };
    },
  });
})(angular, CRM.$, CRM._);
