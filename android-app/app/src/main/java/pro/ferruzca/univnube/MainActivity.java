package pro.ferruzca.univnube;

import android.annotation.SuppressLint;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.net.ConnectivityManager;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.net.Uri;
import android.os.Bundle;
import android.os.Environment;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.PermissionRequest;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.FrameLayout;
import android.widget.Toast;

import androidx.activity.OnBackPressedCallback;
import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.browser.customtabs.CustomTabsIntent;

import java.net.URISyntaxException;

import pro.ferruzca.univnube.databinding.ActivityMainBinding;

public final class MainActivity extends AppCompatActivity {
    private ActivityMainBinding binding;
    private ValueCallback<Uri[]> filePathCallback;
    private ActivityResultLauncher<Intent> filePickerLauncher;
    private boolean suppressNavigationSelection;
    private View customView;
    private WebChromeClient.CustomViewCallback customViewCallback;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        binding = ActivityMainBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        configureToolbar();
        configureBottomNavigation();
        configureSwipeRefresh();
        configureFilePicker();
        configureRetryActions();
        configureBackNavigation();
        configureWebView(savedInstanceState);
    }

    private void configureToolbar() {
        binding.topAppBar.setTitle(getString(R.string.app_name));
        binding.topAppBar.setSubtitle(getString(R.string.app_subtitle));
    }

    private void configureBottomNavigation() {
        binding.bottomNav.setOnItemSelectedListener(item -> {
            if (suppressNavigationSelection) {
                return true;
            }

            int itemId = item.getItemId();

            if (itemId == R.id.nav_home) {
                binding.webView.loadUrl(BuildConfig.HOME_URL);
                return true;
            }

            if (itemId == R.id.nav_courses) {
                binding.webView.loadUrl(BuildConfig.CATALOG_URL);
                return true;
            }

            if (itemId == R.id.nav_dashboard) {
                binding.webView.loadUrl(BuildConfig.DASHBOARD_URL);
                return true;
            }

            if (itemId == R.id.nav_apk) {
                binding.webView.loadUrl(BuildConfig.APK_URL);
                return true;
            }

            return false;
        });
    }

    private void configureSwipeRefresh() {
        binding.swipeRefresh.setOnRefreshListener(() -> binding.webView.reload());
        binding.swipeRefresh.setColorSchemeResources(
            android.R.color.holo_purple,
            android.R.color.holo_blue_bright,
            android.R.color.holo_red_light
        );
    }

    private void configureFilePicker() {
        filePickerLauncher = registerForActivityResult(
            new ActivityResultContracts.StartActivityForResult(),
            result -> {
                if (filePathCallback == null) {
                    return;
                }

                Uri[] uris = null;
                if (result.getResultCode() == RESULT_OK && result.getData() != null) {
                    Intent data = result.getData();

                    if (data.getClipData() != null) {
                        uris = clipDataToUris(data);
                    } else if (data.getData() != null) {
                        uris = new Uri[] { data.getData() };
                    }
                }

                filePathCallback.onReceiveValue(uris);
                filePathCallback = null;
            }
        );
    }

    private void configureRetryActions() {
        binding.retryButton.setOnClickListener(v -> {
            hideOfflineState();
            binding.webView.loadUrl(BuildConfig.HOME_URL);
        });

        binding.openSiteButton.setOnClickListener(v -> openExternalUri(Uri.parse(BuildConfig.HOME_URL)));
    }

    private void configureBackNavigation() {
        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (customView != null) {
                    hideCustomView();
                    return;
                }

                if (binding.webView.canGoBack()) {
                    binding.webView.goBack();
                } else {
                    finish();
                }
            }
        });
    }

    @SuppressLint("SetJavaScriptEnabled")
    private void configureWebView(@Nullable Bundle savedInstanceState) {
        WebSettings settings = binding.webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setJavaScriptCanOpenWindowsAutomatically(true);
        settings.setLoadWithOverviewMode(true);
        settings.setUseWideViewPort(true);
        settings.setSupportZoom(false);
        settings.setBuiltInZoomControls(false);
        settings.setDisplayZoomControls(false);
        settings.setMediaPlaybackRequiresUserGesture(false);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(true);
        settings.setCacheMode(WebSettings.LOAD_DEFAULT);
        settings.setUserAgentString(settings.getUserAgentString() + " UniVNubeAndroid/" + BuildConfig.VERSION_NAME);

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(binding.webView, true);

        binding.webView.setOverScrollMode(View.OVER_SCROLL_NEVER);
        binding.webView.setKeepScreenOn(true);
        binding.webView.setWebViewClient(new UniWebViewClient());
        binding.webView.setWebChromeClient(new UniWebChromeClient());
        binding.webView.setDownloadListener(createDownloadListener());

        if (savedInstanceState != null) {
            binding.webView.restoreState(savedInstanceState);
        } else {
            binding.webView.loadUrl(BuildConfig.HOME_URL);
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        binding.webView.onResume();
        binding.webView.resumeTimers();
    }

    @Override
    protected void onPause() {
        binding.webView.onPause();
        binding.webView.pauseTimers();
        super.onPause();
    }

    @Override
    protected void onSaveInstanceState(@NonNull Bundle outState) {
        super.onSaveInstanceState(outState);
        binding.webView.saveState(outState);
    }

    @Override
    protected void onDestroy() {
        if (customView != null) {
            hideCustomView();
        }

        if (filePathCallback != null) {
            filePathCallback.onReceiveValue(null);
            filePathCallback = null;
        }

        binding.webView.setDownloadListener(null);
        binding.webView.setWebChromeClient(null);
        binding.webView.setWebViewClient(null);
        binding.webView.destroy();

        super.onDestroy();
    }

    private DownloadListener createDownloadListener() {
        return (url, userAgent, contentDisposition, mimeType, contentLength) -> {
            if (url == null || url.isEmpty()) {
                toast(getString(R.string.apk_download_error));
                return;
            }

            try {
                Uri uri = Uri.parse(url);
                DownloadManager.Request request = new DownloadManager.Request(uri);
                String effectiveMime = mimeType != null && !mimeType.isEmpty()
                    ? mimeType
                    : "application/octet-stream";

                request.setMimeType(effectiveMime);
                request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                request.setTitle(getString(R.string.apk_download_title));
                request.setDescription(getString(R.string.apk_download_description));
                request.allowScanningByMediaScanner();
                request.setDestinationInExternalPublicDir(
                    Environment.DIRECTORY_DOWNLOADS,
                    android.webkit.URLUtil.guessFileName(url, contentDisposition, effectiveMime)
                );

                String cookies = CookieManager.getInstance().getCookie(url);
                if (cookies != null) {
                    request.addRequestHeader("Cookie", cookies);
                }
                request.addRequestHeader("User-Agent", userAgent);

                DownloadManager downloadManager = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
                if (downloadManager != null) {
                    downloadManager.enqueue(request);
                    toast(getString(R.string.apk_download_started));
                    return;
                }
            } catch (Exception ignored) {
                // Fallback below.
            }

            openExternalUri(Uri.parse(url));
        };
    }

    private void syncBottomNavigation(String url) {
        int targetItemId;

        if (url.contains("/catalogo") || url.contains("/cursos")) {
            targetItemId = R.id.nav_courses;
        } else if (url.contains("/dashboard") || url.contains("/perfil") || url.contains("/mis-cursos") || url.contains("/mis-certificados")) {
            targetItemId = R.id.nav_dashboard;
        } else if (url.contains("/apk")) {
            targetItemId = R.id.nav_apk;
        } else {
            targetItemId = R.id.nav_home;
        }

        if (binding.bottomNav.getSelectedItemId() != targetItemId) {
            suppressNavigationSelection = true;
            binding.bottomNav.setSelectedItemId(targetItemId);
            suppressNavigationSelection = false;
        }
    }

    private boolean isInternalUrl(@NonNull Uri uri) {
        String host = uri.getHost();
        return host != null && host.equals(Uri.parse(BuildConfig.BASE_URL).getHost());
    }

    private boolean handleSpecialSchemes(@NonNull Uri uri) {
        String scheme = uri.getScheme();
        if (scheme == null) {
            return false;
        }

        if (scheme.equals("mailto") || scheme.equals("tel") || scheme.equals("whatsapp")) {
            openExternalIntent(new Intent(Intent.ACTION_VIEW, uri));
            return true;
        }

        if (scheme.equals("intent")) {
            try {
                Intent intent = Intent.parseUri(uri.toString(), Intent.URI_INTENT_SCHEME);
                openExternalIntent(intent);
                return true;
            } catch (URISyntaxException ignored) {
                return false;
            }
        }

        return false;
    }

    private void openExternalUri(@NonNull Uri uri) {
        try {
            CustomTabsIntent tabsIntent = new CustomTabsIntent.Builder()
                .setShowTitle(true)
                .build();
            tabsIntent.launchUrl(this, uri);
        } catch (ActivityNotFoundException ignored) {
            openExternalIntent(new Intent(Intent.ACTION_VIEW, uri));
        }
    }

    private void openExternalIntent(@NonNull Intent intent) {
        intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        try {
            startActivity(intent);
        } catch (ActivityNotFoundException ignored) {
            toast(getString(R.string.external_browser_error));
        }
    }

    private void showOfflineState() {
        binding.offlineState.setVisibility(View.VISIBLE);
        binding.swipeRefresh.setVisibility(View.GONE);
        binding.loadingBar.setVisibility(View.GONE);
        binding.swipeRefresh.setRefreshing(false);
    }

    private void hideOfflineState() {
        binding.offlineState.setVisibility(View.GONE);
        if (customView == null) {
            binding.swipeRefresh.setVisibility(View.VISIBLE);
        }
    }

    private boolean hasNetwork() {
        ConnectivityManager manager = (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
        if (manager == null) {
            return false;
        }

        Network network = manager.getActiveNetwork();
        if (network == null) {
            return false;
        }

        NetworkCapabilities capabilities = manager.getNetworkCapabilities(network);
        return capabilities != null && capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET);
    }

    private void showCustomView(@NonNull View view, @NonNull WebChromeClient.CustomViewCallback callback) {
        if (customView != null) {
            callback.onCustomViewHidden();
            return;
        }

        customView = view;
        customViewCallback = callback;

        binding.customViewContainer.addView(
            view,
            new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT)
        );
        binding.customViewContainer.setVisibility(View.VISIBLE);
        binding.topAppBar.setVisibility(View.GONE);
        binding.loadingBar.setVisibility(View.GONE);
        binding.swipeRefresh.setVisibility(View.GONE);
        binding.bottomNav.setVisibility(View.GONE);
        binding.customViewContainer.setKeepScreenOn(true);
        enterImmersiveMode();
    }

    private void hideCustomView() {
        if (customView == null) {
            return;
        }

        binding.customViewContainer.removeView(customView);
        binding.customViewContainer.setVisibility(View.GONE);
        binding.customViewContainer.setKeepScreenOn(false);
        customView = null;

        if (customViewCallback != null) {
            customViewCallback.onCustomViewHidden();
            customViewCallback = null;
        }

        binding.topAppBar.setVisibility(View.VISIBLE);
        binding.swipeRefresh.setVisibility(View.VISIBLE);
        binding.bottomNav.setVisibility(View.VISIBLE);
        exitImmersiveMode();
    }

    private void enterImmersiveMode() {
        View decorView = getWindow().getDecorView();
        decorView.setSystemUiVisibility(
            View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY
                | View.SYSTEM_UI_FLAG_LAYOUT_STABLE
                | View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION
                | View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN
                | View.SYSTEM_UI_FLAG_HIDE_NAVIGATION
                | View.SYSTEM_UI_FLAG_FULLSCREEN
        );
    }

    private void exitImmersiveMode() {
        getWindow().getDecorView().setSystemUiVisibility(View.SYSTEM_UI_FLAG_LAYOUT_STABLE);
    }

    private Uri[] clipDataToUris(@NonNull Intent data) {
        if (data.getClipData() == null) {
            return new Uri[0];
        }

        int itemCount = data.getClipData().getItemCount();
        Uri[] uris = new Uri[itemCount];

        for (int index = 0; index < itemCount; index++) {
            uris[index] = data.getClipData().getItemAt(index).getUri();
        }

        return uris;
    }

    private void toast(String message) {
        Toast.makeText(this, message, Toast.LENGTH_SHORT).show();
    }

    private final class UniWebViewClient extends WebViewClient {
        @Override
        public void onPageStarted(WebView view, String url, Bitmap favicon) {
            super.onPageStarted(view, url, favicon);
            hideOfflineState();
            binding.loadingBar.setVisibility(View.VISIBLE);
            binding.swipeRefresh.setRefreshing(false);
            syncBottomNavigation(url);
        }

        @Override
        public void onPageFinished(WebView view, String url) {
            super.onPageFinished(view, url);
            binding.loadingBar.setVisibility(View.GONE);
            binding.swipeRefresh.setRefreshing(false);
            syncBottomNavigation(url);
        }

        @Override
        public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            Uri uri = request.getUrl();

            if (handleSpecialSchemes(uri)) {
                return true;
            }

            if ("http".equals(uri.getScheme()) || "https".equals(uri.getScheme())) {
                if (isInternalUrl(uri)) {
                    return false;
                }
                openExternalUri(uri);
                return true;
            }

            return super.shouldOverrideUrlLoading(view, request);
        }

        @Override
        public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
            super.onReceivedError(view, request, error);

            if (request.isForMainFrame() && !hasNetwork()) {
                showOfflineState();
            }
        }
    }

    private final class UniWebChromeClient extends WebChromeClient {
        @Override
        public void onProgressChanged(WebView view, int newProgress) {
            super.onProgressChanged(view, newProgress);
            binding.loadingBar.setProgress(newProgress);
            binding.loadingBar.setVisibility(newProgress >= 100 ? View.GONE : View.VISIBLE);
        }

        @Override
        public void onShowCustomView(View view, CustomViewCallback callback) {
            showCustomView(view, callback);
        }

        @Override
        public void onHideCustomView() {
            hideCustomView();
        }

        @Override
        public void onPermissionRequest(PermissionRequest request) {
            runOnUiThread(() -> request.grant(request.getResources()));
        }

        @Override
        public boolean onShowFileChooser(WebView webView, ValueCallback<Uri[]> filePathCallback, FileChooserParams fileChooserParams) {
            if (MainActivity.this.filePathCallback != null) {
                MainActivity.this.filePathCallback.onReceiveValue(null);
            }

            MainActivity.this.filePathCallback = filePathCallback;

            Intent chooserIntent;
            try {
                chooserIntent = fileChooserParams.createIntent();
            } catch (Exception exception) {
                Intent fallbackIntent = new Intent(Intent.ACTION_GET_CONTENT);
                fallbackIntent.addCategory(Intent.CATEGORY_OPENABLE);
                fallbackIntent.setType("*/*");
                chooserIntent = Intent.createChooser(fallbackIntent, getString(R.string.file_picker_title));
            }

            chooserIntent.putExtra(Intent.EXTRA_ALLOW_MULTIPLE, fileChooserParams.getMode() == FileChooserParams.MODE_OPEN_MULTIPLE);
            filePickerLauncher.launch(chooserIntent);
            return true;
        }
    }
}
