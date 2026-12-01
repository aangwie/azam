class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.username,
    required this.email,
    this.avatar,
    this.googleConnected = false,
    this.role = 'user',
  });

  final int id;
  final String name;
  final String username;
  final String email;
  final String? avatar;
  final bool googleConnected;
  final String role;

  bool get isAdmin => role == 'admin';

  String get roleLabel => isAdmin ? 'Admin' : 'User';

  String get initials {
    final parts = name.trim().split(RegExp(r'\s+')).where((part) => part.isNotEmpty);
    if (parts.isEmpty) {
      return 'A';
    }

    return parts.take(2).map((part) => part[0].toUpperCase()).join();
  }

  String get loginMethod => googleConnected ? 'Google' : 'Username & password';

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?)?.trim().isNotEmpty == true
          ? json['name'] as String
          : (json['username'] as String? ?? 'Pengguna'),
      username: json['username'] as String? ?? '',
      email: json['email'] as String? ?? '',
      avatar: json['avatar'] as String?,
      googleConnected: json['google_connected'] == true,
      role: (json['role'] as String?)?.isNotEmpty == true
          ? json['role'] as String
          : 'user',
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'name': name,
      'username': username,
      'email': email,
      'avatar': avatar,
      'google_connected': googleConnected,
      'role': role,
    };
  }
}
