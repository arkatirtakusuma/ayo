import {
    createIcons,
    // Navigation
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    // Hero & section
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info,
    // Fitur
    MapPin, Clock, MessageCircle,
    // Dashboard (siap pakai nanti)
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, User, LogOut,
    Loader2, MapPinned, Camera, Image,
} from 'lucide';

const icons = {
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info,
    MapPin, Clock, MessageCircle,
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, User, LogOut,
    Loader2, MapPinned, Camera, Image,
};

document.addEventListener('DOMContentLoaded', function() {
    createIcons({ icons });
});