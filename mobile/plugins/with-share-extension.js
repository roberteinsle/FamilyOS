// Plain JavaScript because Expo loads config plugins without compiling them.
const fs = require('node:fs');
const path = require('node:path');

const plist = require('@expo/plist').default;
const { withDangerousMod, withEntitlementsPlist, withXcodeProject } = require('expo/config-plugins');

const texts = Object.fromEntries(['en', 'de', 'fr', 'es'].map((language) => [language, require(`../src/i18n/${language}.json`)]));

const TARGET = 'ShareExtension';
const SOURCE = 'ShareViewController.swift';
const EMBED_PHASE = 'Embed Foundation Extensions';
const APP_GROUPS = 'com.apple.security.application-groups';

/** Links and texts, but no files (a file is a public.url too). Apps often add a preview image, so other attachments are fine. */
const ACTIVATION_RULE = `SUBQUERY(extensionItems, $item, SUBQUERY($item.attachments, $file, (ANY $file.registeredTypeIdentifiers UTI-CONFORMS-TO "public.url" OR ANY $file.registeredTypeIdentifiers UTI-CONFORMS-TO "public.plain-text") AND NOT (ANY $file.registeredTypeIdentifiers UTI-CONFORMS-TO "public.file-url")).@count >= 1).@count >= 1`;

const shareTexts = (all) =>
  Object.fromEntries(
    Object.entries(all)
      .filter(([key]) => key.startsWith('share.'))
      .map(([key, text]) => [key.slice('share.'.length), text]),
  );

/**
 * Adds the share extension (share-extension/) to the generated Xcode project. App and extension share
 * one app group; it also serves as the Keychain group with the sign-in.
 *
 * @type {import('expo/config-plugins').ConfigPlugin<{ group: string }>}
 */
const withShareExtension = (config, { group }) => {
  const bundleIdentifier = `${config.ios?.bundleIdentifier}.share`;
  const entitlements = { [APP_GROUPS]: [group] };

  // EAS creates the certificates and profiles for the extension from this.
  const eas = config.extra?.eas;
  config.extra = {
    ...config.extra,
    eas: { ...eas, build: { experimental: { ios: { appExtensions: [{ targetName: TARGET, bundleIdentifier, entitlements }] } } } },
  };

  config = withEntitlementsPlist(config, (mod) => {
    mod.modResults[APP_GROUPS] = [group];
    return mod;
  });

  config = withDangerousMod(config, [
    'ios',
    (mod) => {
      const target = path.join(mod.modRequest.platformProjectRoot, TARGET);
      fs.mkdirSync(target, { recursive: true });
      fs.copyFileSync(path.join(mod.modRequest.projectRoot, 'share-extension', SOURCE), path.join(target, SOURCE));
      fs.writeFileSync(path.join(target, `${TARGET}.entitlements`), plist.build(entitlements));
      fs.writeFileSync(
        path.join(target, 'Info.plist'),
        plist.build({
          CFBundleDevelopmentRegion: 'en',
          CFBundleLocalizations: Object.keys(texts),
          CFBundleDisplayName: config.name,
          CFBundleExecutable: '$(EXECUTABLE_NAME)',
          CFBundleIdentifier: '$(PRODUCT_BUNDLE_IDENTIFIER)',
          CFBundleInfoDictionaryVersion: '6.0',
          CFBundleName: '$(PRODUCT_NAME)',
          CFBundlePackageType: '$(PRODUCT_BUNDLE_PACKAGE_TYPE)',
          CFBundleShortVersionString: '$(MARKETING_VERSION)',
          CFBundleVersion: '$(CURRENT_PROJECT_VERSION)',
          NSAppTransportSecurity: { NSAllowsLocalNetworking: true },
          NSExtension: {
            NSExtensionAttributes: { NSExtensionActivationRule: ACTIVATION_RULE },
            NSExtensionPointIdentifier: 'com.apple.share-services',
            NSExtensionPrincipalClass: 'ShareViewController',
          },
          SharedGroup: group,
          ShareTexts: Object.fromEntries(Object.entries(texts).map(([language, all]) => [language, shareTexts(all)])),
        }),
      );
      return mod;
    },
  ]);

  return withXcodeProject(config, (mod) => {
    const project = mod.modResults;
    if (project.pbxTargetByName(TARGET)) {
      return mod;
    }

    const target = project.generateUuid();
    const settings = {
      CODE_SIGN_ENTITLEMENTS: `"${TARGET}/${TARGET}.entitlements"`,
      CODE_SIGN_STYLE: 'Automatic',
      ...(config.ios?.appleTeamId ? { DEVELOPMENT_TEAM: config.ios.appleTeamId } : {}),
      CURRENT_PROJECT_VERSION: `"${config.ios?.buildNumber ?? '1'}"`,
      GENERATE_INFOPLIST_FILE: 'NO',
      INFOPLIST_FILE: `"${TARGET}/Info.plist"`,
      IPHONEOS_DEPLOYMENT_TARGET: '"16.4"',
      LD_RUNPATH_SEARCH_PATHS: ['"$(inherited)"', '"@executable_path/Frameworks"', '"@executable_path/../../Frameworks"'],
      MARKETING_VERSION: `"${config.version ?? '1.0'}"`,
      PRODUCT_BUNDLE_IDENTIFIER: `"${bundleIdentifier}"`,
      PRODUCT_NAME: '"$(TARGET_NAME)"',
      SKIP_INSTALL: 'YES',
      SWIFT_VERSION: '5.0',
      TARGETED_DEVICE_FAMILY: '"1"',
    };
    const configurations = project.addXCConfigurationList(
      [
        { name: 'Debug', isa: 'XCBuildConfiguration', buildSettings: { ...settings, SWIFT_OPTIMIZATION_LEVEL: '"-Onone"' } },
        { name: 'Release', isa: 'XCBuildConfiguration', buildSettings: { ...settings, SWIFT_COMPILATION_MODE: 'wholemodule' } },
      ],
      'Release',
      `Build configuration list for PBXNativeTarget "${TARGET}"`,
    );
    const product = project.addProductFile(TARGET, {
      basename: `${TARGET}.appex`,
      group: EMBED_PHASE,
      explicitFileType: 'wrapper.app-extension',
      settings: { ATTRIBUTES: ['RemoveHeadersOnCopy'] },
      includeInIndex: 0,
      path: `${TARGET}.appex`,
      sourceTree: 'BUILT_PRODUCTS_DIR',
    });
    const nativeTarget = {
      uuid: target,
      pbxNativeTarget: {
        isa: 'PBXNativeTarget',
        name: TARGET,
        productName: TARGET,
        productReference: product.fileRef,
        productType: '"com.apple.product-type.app-extension"',
        buildConfigurationList: configurations.uuid,
        buildPhases: [],
        buildRules: [],
        dependencies: [],
      },
    };
    project.addToPbxNativeTargetSection(nativeTarget);
    project.addToPbxProjectSection(nativeTarget);

    project.addBuildPhase([SOURCE], 'PBXSourcesBuildPhase', 'Sources', target, 'app_extension', '""');
    project.addBuildPhase([], 'PBXFrameworksBuildPhase', 'Frameworks', target, 'app_extension', '""');
    const app = project.getFirstTarget().uuid;
    project.addBuildPhase([], 'PBXCopyFilesBuildPhase', EMBED_PHASE, app, 'app_extension', '""');
    project.buildPhaseObject('PBXCopyFilesBuildPhase', EMBED_PHASE, app).files.push({ value: product.uuid, comment: `${product.basename} in ${product.group}` });
    project.addToPbxBuildFileSection(product);
    project.hash.project.objects.PBXTargetDependency ??= {};
    project.hash.project.objects.PBXContainerItemProxy ??= {};
    project.addTargetDependency(app, [target]);

    const group = project.addPbxGroup([SOURCE, 'Info.plist', `${TARGET}.entitlements`], TARGET, TARGET);
    project.addToPbxGroup(group.uuid, project.getFirstProject().firstProject.mainGroup);

    return mod;
  });
};

module.exports = withShareExtension;
