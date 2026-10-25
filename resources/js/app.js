import {
    createIcons,
    // Navigation & umum
    Search, ArrowRight, ArrowUp, ArrowDown, ChevronDown, ChevronUp, ChevronLeft, ChevronRight,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    // Hero & section utama
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle,
    // Fitur section
    MapPin, Clock, MessageCircle,
    // Dashboard (siap untuk nanti)
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, User, LogOut,
    Loader2, MapPinned, Camera, Image,
} from 'lucide';

const icons = {
    Search, ArrowRight, ArrowUp, ArrowDown, ChevronDown, ChevronUp, ChevronLeft, ChevronRight,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle,
    MapPin, Clock, MessageCircle,
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, User, LogOut,
    Loader2, MapPinned, Camera, Image,
};

document.addEventListener('DOMContentLoaded', function() {
    createIcons({ icons });
});