import Security
import SwiftUI
import UIKit
import UniformTypeIdentifiers

/// "FamilyOS" in the share sheet of TikTok, Instagram, Safari …: sends the link to the family's
/// server, which reads the recipe, and stays in the app the person came from.
/// Settings and texts come from Info.plist, written by plugins/with-share-extension.js.
@objc(ShareViewController)
final class ShareViewController: UIViewController {
  override func viewDidLoad() {
    super.viewDidLoad()
    view.backgroundColor = .systemBackground

    let items = extensionContext?.inputItems.compactMap { $0 as? NSExtensionItem } ?? []
    let model = ShareModel(items: items)
    let host = UIHostingController(rootView: ShareView(model: model) { [weak self] in
      self?.extensionContext?.completeRequest(returningItems: nil)
    })
    addChild(host)
    host.view.frame = view.bounds
    host.view.autoresizingMask = [.flexibleWidth, .flexibleHeight]
    view.addSubview(host.view)
    host.didMove(toParent: self)
  }
}

// MARK: - Screen

private struct ShareView: View {
  @ObservedObject var model: ShareModel
  let close: () -> Void

  @ScaledMetric(relativeTo: .largeTitle) private var symbolSize = 56
  private let tint = Color(uiColor: UIColor { $0.userInterfaceStyle == .dark
    ? UIColor(red: 0.863, green: 0.702, blue: 0.827, alpha: 1)
    : UIColor(red: 0.290, green: 0.137, blue: 0.263, alpha: 1) })
  private let onTint = Color(uiColor: UIColor { $0.userInterfaceStyle == .dark
    ? UIColor(red: 0.165, green: 0.078, blue: 0.153, alpha: 1)
    : .white })

  var body: some View {
    NavigationStack {
      ScrollView {
        VStack(spacing: 16) {
          switch model.state {
          case .sending:
            ProgressView().controlSize(.large)
            Text(Texts["sending"]).font(.title2.bold())
          case let .asking(question):
            symbol("sparkles", color: tint)
            Text(question.fill(Texts["askTitle"])).font(.title2.bold()).accessibilityAddTraits(.isHeader)
            Text(question.fill(Texts["askText"])).foregroundStyle(.secondary)
            Text(Texts["askLater"]).font(.footnote).foregroundStyle(.secondary)
            if let privacy = question.privacy {
              Link(Texts["privacy"], destination: privacy).frame(minHeight: 44)
            }
          case .sent:
            symbol("checkmark.circle.fill", color: .green)
            Text(Texts["sentTitle"]).font(.title2.bold()).accessibilityAddTraits(.isHeader)
            Text(Texts["sentText"]).foregroundStyle(.secondary)
          case let .failed(message, canRetry):
            symbol("exclamationmark.circle.fill", color: .red)
            Text(Texts["failedTitle"]).font(.title2.bold()).accessibilityAddTraits(.isHeader)
            Text(message).foregroundStyle(.secondary)
            if canRetry {
              Button(Texts["retry"]) { Task { await model.send() } }
                .font(.headline)
                .frame(minHeight: 44)
            }
          }
        }
        .multilineTextAlignment(.center)
        .frame(maxWidth: .infinity)
        .padding(.horizontal, 24)
        .padding(.top, 48)
      }
      .safeAreaInset(edge: .bottom) {
        switch model.state {
        case .sending:
          EmptyView()
        case let .asking(question):
          VStack(spacing: 8) {
            mainButton(Texts["allow"]) { Task { await model.answer(question, allowed: true) } }
            Button { Task { await model.answer(question, allowed: false) } } label: {
              Text(Texts["deny"]).font(.headline).frame(maxWidth: .infinity, minHeight: 48)
            }
          }
          .padding(.horizontal, 24)
          .padding(.vertical, 12)
          .background(.background)
        case .sent, .failed:
          mainButton(Texts["done"], action: close)
            .padding(.horizontal, 24)
            .padding(.vertical, 12)
        }
      }
      .navigationTitle(Bundle.main.object(forInfoDictionaryKey: "CFBundleDisplayName") as? String ?? "")
      .navigationBarTitleDisplayMode(.inline)
      .toolbar {
        if model.state.canCancel {
          ToolbarItem(placement: .cancellationAction) { Button(Texts["cancel"], action: close) }
        }
      }
    }
    .tint(tint)
    .task { await model.send() }
  }

  private func mainButton(_ title: String, action: @escaping () -> Void) -> some View {
    Button(action: action) {
      Text(title).font(.headline).foregroundStyle(onTint).frame(maxWidth: .infinity, minHeight: 34)
    }
    .buttonStyle(.borderedProminent)
    .buttonBorderShape(.capsule)
  }

  private func symbol(_ name: String, color: Color) -> some View {
    Image(systemName: name).font(.system(size: symbolSize)).foregroundStyle(color).accessibilityHidden(true)
  }
}

// MARK: - Sending

@MainActor
private final class ShareModel: ObservableObject {
  enum State: Equatable {
    case sending
    /// Nothing has been read yet: the server wants the person's answer about the AI provider first.
    case asking(AiQuestion)
    case sent
    case failed(message: String, canRetry: Bool)

    var canCancel: Bool {
      switch self {
      case .sending, .asking: true
      case .sent, .failed: false
      }
    }
  }

  @Published private(set) var state = State.sending

  private let items: [NSExtensionItem]
  /// The same for every attempt, so a repeated request does not read the recipe twice.
  private let id = UUID().uuidString.lowercased()

  init(items: [NSExtensionItem]) {
    self.items = items
  }

  func send() async {
    state = .sending
    let result = await attempt()
    state = result
    switch result {
    case .sending:
      break
    case let .asking(question):
      UIAccessibility.post(notification: .announcement, argument: question.fill(Texts["askTitle"]))
    case .sent:
      UINotificationFeedbackGenerator().notificationOccurred(.success)
      UIAccessibility.post(notification: .announcement, argument: Texts["sentTitle"])
    case let .failed(message, _):
      UINotificationFeedbackGenerator().notificationOccurred(.error)
      UIAccessibility.post(notification: .announcement, argument: message)
    }
  }

  /// Saves the answer for this person and provider, then sends the link again. Whatever goes wrong
  /// here, the server still has no permission and asks again.
  func answer(_ question: AiQuestion, allowed: Bool) async {
    state = .sending
    if let credentials = Credentials.load() {
      _ = await call(credentials, "PUT", "api/me/ai-consent", AiAnswer(provider: question.provider, allowed: allowed))
    }
    await send()
  }

  private func attempt() async -> State {
    guard let credentials = Credentials.load() else {
      return .failed(message: Texts["signedOut"], canRetry: false)
    }
    let shared = await SharedContent.read(from: items)
    guard shared.link != nil || shared.text != nil else {
      return .failed(message: Texts["nothing"], canRetry: false)
    }

    let body = ImportRequest(id: id, url: shared.link, text: shared.text)
    guard let (data, status) = await call(credentials, "POST", "api/recipe-imports", body) else {
      return .failed(message: Texts["offline"], canRetry: true)
    }

    switch status {
    case 200..<300:
      return .sent
    case 401:
      return .failed(message: Texts["signedOut"], canRetry: false)
    case 409:
      guard let question = try? JSONDecoder().decode(ServerQuestion.self, from: data).ai_consent else {
        return .failed(message: Texts["failed"], canRetry: true)
      }
      return .asking(question)
    case 422:
      // The server explains it in the person's language, e.g. three recipes are still being read.
      let answer = try? JSONDecoder().decode(ServerMessage.self, from: data)
      return .failed(message: answer?.message ?? Texts["failed"], canRetry: true)
    case 429:
      return .failed(message: Texts["tooMany"], canRetry: true)
    default:
      return .failed(message: Texts["failed"], canRetry: true)
    }
  }

  /// nil: the server was not reachable.
  private func call(_ credentials: Credentials, _ method: String, _ path: String, _ body: some Encodable) async -> (Data, Int)? {
    var request = URLRequest(url: credentials.server.appendingPathComponent(path), timeoutInterval: 20)
    request.httpMethod = method
    request.setValue("application/json", forHTTPHeaderField: "Accept")
    request.setValue("application/json", forHTTPHeaderField: "Content-Type")
    request.setValue(Texts.language, forHTTPHeaderField: "Accept-Language")
    request.setValue("Bearer \(credentials.token)", forHTTPHeaderField: "Authorization")
    request.httpBody = try? JSONEncoder().encode(body)

    // Nothing of the family may end up in a cache or cookie store of the extension.
    guard let (data, response) = try? await URLSession(configuration: .ephemeral).data(for: request) else {
      return nil
    }

    return (data, (response as? HTTPURLResponse)?.statusCode ?? 0)
  }
}

private struct ImportRequest: Encodable {
  let id: String
  let url: String?
  let text: String?
  let can_ask_ai_consent = true
}

private struct AiAnswer: Encodable {
  let provider: String
  let allowed: Bool
}

private struct ServerQuestion: Decodable {
  let ai_consent: AiQuestion
}

/// Who would read the shared content, as the server names it.
private struct AiQuestion: Decodable, Equatable {
  let provider: String
  let provider_name: String
  let privacy_url: String?

  var privacy: URL? { privacy_url.flatMap(URL.init(string:)) }

  func fill(_ text: String) -> String {
    text.replacingOccurrences(of: "{provider}", with: provider_name)
  }
}

private struct ServerMessage: Decodable {
  let message: String
}

// MARK: - What was shared

/// Apps share a link as a link, as text with the link in it, or both.
private struct SharedContent {
  var link: String?
  var text: String?

  /// Limit of the server for the text next to a link.
  private static let maxText = 20_000

  static func read(from items: [NSExtensionItem]) async -> SharedContent {
    var link: String?
    var texts: [String] = []

    for item in items {
      if let caption = item.attributedContentText?.string {
        texts.append(caption)
      }
      for provider in item.attachments ?? [] {
        if provider.hasItemConformingToTypeIdentifier(UTType.url.identifier) {
          let value = try? await provider.loadItem(forTypeIdentifier: UTType.url.identifier)
          let url = (value as? URL) ?? (value as? Data).flatMap { URL(dataRepresentation: $0, relativeTo: nil) }
          if link == nil, let url, isWeb(url) {
            link = url.absoluteString
          }
        } else if provider.hasItemConformingToTypeIdentifier(UTType.plainText.identifier) {
          let value = try? await provider.loadItem(forTypeIdentifier: UTType.plainText.identifier)
          if let text = (value as? String) ?? (value as? Data).flatMap({ String(data: $0, encoding: .utf8) }) {
            texts.append(text)
          }
        }
      }
    }

    var seen = Set<String>()
    let text = texts
      .map { $0.trimmingCharacters(in: .whitespacesAndNewlines) }
      .filter { !$0.isEmpty && $0 != link && seen.insert($0).inserted }
      .joined(separator: "\n\n")

    return SharedContent(link: link ?? firstLink(in: text), text: text.isEmpty ? nil : String(text.prefix(maxText)))
  }

  private static func firstLink(in text: String) -> String? {
    let detector = try? NSDataDetector(types: NSTextCheckingResult.CheckingType.link.rawValue)
    let matches = detector?.matches(in: text, range: NSRange(text.startIndex..., in: text)) ?? []

    return matches.compactMap(\.url).first(where: isWeb)?.absoluteString
  }

  private static func isWeb(_ url: URL) -> Bool {
    url.scheme?.lowercased() == "https" || url.scheme?.lowercased() == "http"
  }
}

// MARK: - Sign-in of the app

/// Written by the app through expo-secure-store (src/lib/storage.ts), read here from the shared Keychain group.
private struct Credentials: Decodable {
  let serverUrl: String
  let token: String

  var server: URL { URL(string: serverUrl)! }

  static func load() -> Credentials? {
    let query: [CFString: Any] = [
      kSecClass: kSecClassGenericPassword,
      kSecAttrService: "app:no-auth",
      kSecAttrAccount: Data("familyos.credentials".utf8),
      kSecAttrAccessGroup: Bundle.main.object(forInfoDictionaryKey: "SharedGroup") as? String ?? "",
      kSecMatchLimit: kSecMatchLimitOne,
      kSecReturnData: true,
    ]
    var item: CFTypeRef?
    guard SecItemCopyMatching(query as CFDictionary, &item) == errSecSuccess, let data = item as? Data,
      let credentials = try? JSONDecoder().decode(Credentials.self, from: data), URL(string: credentials.serverUrl) != nil
    else {
      return nil
    }

    return credentials
  }
}

// MARK: - Texts

/// The "share.*" texts of src/i18n/*.json.
private enum Texts {
  private static let all = Bundle.main.object(forInfoDictionaryKey: "ShareTexts") as? [String: [String: String]] ?? [:]

  static let language = Bundle.preferredLocalizations(from: ["en"] + all.keys.filter { $0 != "en" }.sorted()).first ?? "en"

  static subscript(key: String) -> String {
    all[language]?[key] ?? all["en"]?[key] ?? key
  }
}
